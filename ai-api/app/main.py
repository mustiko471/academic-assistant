import time
import re
from datetime import UTC, datetime
from urllib.parse import quote_plus
from uuid import uuid4

import httpx
from fastapi import Depends, FastAPI, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware
from psycopg import connect

from app.admission_store import create_registration, setup_admission_table
from app.auth_service import (
    create_access_token,
    get_current_user_id,
    get_optional_user_id_from_header,
    hash_password,
    verify_password,
)
from app.auth_store import create_user, get_user_by_email, get_user_by_id, setup_applicant_table
from app.auth_store import (
    update_user_otp,
    update_user_password_name,
    verify_user_email,
)
from app.chat_store import (
    get_session_history,
    get_user_conversations,
    insert_chat_log,
    set_feedback,
    setup_chat_table,
        delete_session_conversation,
)
from app.config import settings
from app.faq_cache import invalidate_faq_cache_namespace, read_faq_cache, write_faq_cache
from app.llm import generate_answer
from app.rag_service import ingest_document, retrieve
from app.rate_limit import chat_rate_limiter
from app.schemas import (
    AdmissionRegistrationRequest,
    AdmissionRegistrationResponse,
    AuthResponse,
    AuthUser,
    ChatRequest,
    ChatResponse,
    DependencyHealthItem,
    DependencyHealthResponse,
    ConversationListResponse,
    FeedbackRequest,
    HealthResponse,
    HistoryResponse,
    IngestRequest,
    OtpRequest,
    OtpStatusResponse,
    OtpVerifyRequest,
    UserAuthRequest,
)
from app.security import verify_admin_token, verify_chat_token, verify_ingest_token
from app.otp_service import generate_otp_code, hash_otp_code, otp_expiration, send_otp_email
from app.policy_store import get_active_policy
from app.response_formatter import format_answer


app = FastAPI(title=settings.app_name)

app.add_middleware(
    CORSMiddleware,
    allow_origins=[
        "http://localhost:3000",
        "http://127.0.0.1:3000",
    ],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


DEFAULT_GUEST_RESTRICTED_KEYWORDS = [
    "daftar",
    "pendaftaran",
    "registrasi",
    "test masuk",
    "tes masuk",
    "isi formulir",
    "formulir",
    "upload berkas",
    "jadwal tes",
]

GUARDRAIL_PROFILES = {
    "strict": {
        "min_context_score": 0.5,
        "nonsense_symbol_ratio_threshold": 0.35,
        "nonsense_digit_ratio_threshold": 0.5,
    },
    "balanced": {
        "min_context_score": 0.35,
        "nonsense_symbol_ratio_threshold": 0.45,
        "nonsense_digit_ratio_threshold": 0.6,
    },
    "lenient": {
        "min_context_score": 0.25,
        "nonsense_symbol_ratio_threshold": 0.6,
        "nonsense_digit_ratio_threshold": 0.75,
    },
}


def _guardrail_profile_name() -> str:
    return settings.guardrail_profile.strip().lower() if settings.guardrail_profile else "balanced"


def _profile_threshold(name: str, key: str, fallback: float) -> float:
    profile = GUARDRAIL_PROFILES.get(name)
    if profile is None:
        return fallback
    return float(profile.get(key, fallback))


def _min_context_score() -> float:
    profile_name = _guardrail_profile_name()
    if profile_name == "custom":
        return settings.min_context_score
    return _profile_threshold(profile_name, "min_context_score", settings.min_context_score)


def _nonsense_symbol_ratio_threshold() -> float:
    profile_name = _guardrail_profile_name()
    if profile_name == "custom":
        return settings.nonsense_symbol_ratio_threshold
    return _profile_threshold(
        profile_name,
        "nonsense_symbol_ratio_threshold",
        settings.nonsense_symbol_ratio_threshold,
    )


def _nonsense_digit_ratio_threshold() -> float:
    profile_name = _guardrail_profile_name()
    if profile_name == "custom":
        return settings.nonsense_digit_ratio_threshold
    return _profile_threshold(
        profile_name,
        "nonsense_digit_ratio_threshold",
        settings.nonsense_digit_ratio_threshold,
    )


def _is_guest_restricted_question(question: str, keywords: list[str]) -> bool:
    lowered = question.lower()
    return any(keyword in lowered for keyword in keywords)


def _is_nonsense_question(question: str) -> bool:
    cleaned = question.strip()
    if cleaned == "":
        return True

    if len(cleaned) < 6:
        return True

    alnum_count = sum(1 for ch in cleaned if ch.isalnum())
    symbol_count = len(cleaned) - alnum_count
    digit_count = sum(1 for ch in cleaned if ch.isdigit())
    total = len(cleaned)

    symbol_ratio = symbol_count / total
    digit_ratio = digit_count / total

    if symbol_ratio >= _nonsense_symbol_ratio_threshold():
        return True

    if digit_ratio >= _nonsense_digit_ratio_threshold():
        return True

    # Cegah input spam seperti "aaaaaaa", "zzzzzz", atau karakter berulang panjang.
    if re.search(r"(.)\1{5,}", cleaned.lower()) is not None:
        return True

    return False


def _is_low_confidence_sources(sources: list[dict]) -> bool:
    if not sources:
        return True

    top_score = sources[0].get("score")
    if top_score is None:
        return True

    try:
        score = float(top_score)
    except (TypeError, ValueError):
        return True

    # Qdrant cosine similarity umumnya berada di rentang 0..1.
    if 0.0 <= score <= 1.0:
        return score < _min_context_score()

    return False


def _has_high_confidence_source(sources: list[dict]) -> bool:
    if not sources:
        return False

    try:
        best_score = max(float(item.get("score", 0.0)) for item in sources if isinstance(item, dict))
    except ValueError:
        return False
    except (TypeError, KeyError):
        return False

    return best_score >= _min_context_score()


def _looks_unknown_answer(answer: str) -> bool:
    lowered = answer.strip().lower()
    markers = [
        settings.unknown_answer_text.strip().lower(),
        "belum tahu",
        "belum menemukan data",
        "data belum tersedia",
    ]

    return any(marker and marker in lowered for marker in markers)


def _grounded_fallback_from_sources(sources: list[dict]) -> str:
    if not sources:
        return settings.unknown_answer_text

    min_score = _min_context_score()
    selected: list[tuple[str, str, float]] = []
    seen_texts: set[str] = set()

    top_score_value = 0.0
    if isinstance(sources[0], dict):
        try:
            top_score_value = float(sources[0].get("score", 0.0))
        except (TypeError, ValueError):
            top_score_value = 0.0

    second_source_min_score = max(min_score, top_score_value - 0.12)

    for item in sources:
        if not isinstance(item, dict):
            continue

        try:
            score = float(item.get("score", 0.0))
        except (TypeError, ValueError):
            continue

        if score < min_score:
            continue

        if len(selected) >= 1 and score < second_source_min_score:
            continue

        text = str(item.get("text") or "").strip()
        if text == "":
            continue

        if text in seen_texts:
            continue

        seen_texts.add(text)
        title = str(item.get("title") or "Dokumen").strip() or "Dokumen"
        selected.append((title, text, score))

        if len(selected) >= 2:
            break

    if not selected:
        top = sources[0] if isinstance(sources[0], dict) else {}
        top_text = str(top.get("text") or "").strip()
        top_title = str(top.get("title") or "Dokumen")
        if top_text == "":
            return settings.unknown_answer_text
        return (
            "Berdasarkan knowledge base, ditemukan informasi berikut:\n"
            f"1. {top_title}: {top_text}"
        )

    if len(selected) == 1:
        title, text, _ = selected[0]
        return (
            "Berdasarkan knowledge base, ditemukan informasi berikut:\n"
            f"1. {title}: {text}"
        )

    first_title, first_text, _ = selected[0]
    second_title, second_text, _ = selected[1]
    return (
        "Berdasarkan knowledge base, ditemukan informasi berikut:\n"
        f"1. {first_title}: {first_text}\n"
        f"2. {second_title}: {second_text}"
    )


def _select_display_sources(sources: list[dict], max_items: int = 2) -> list[dict]:
    if not sources:
        return []

    first = sources[0] if isinstance(sources[0], dict) else None
    if first is None:
        return []

    try:
        top_score = float(first.get("score", 0.0))
    except (TypeError, ValueError):
        top_score = 0.0

    min_score = _min_context_score()
    relative_cutoff = max(min_score, top_score - 0.12)

    selected: list[dict] = []
    for item in sources:
        if not isinstance(item, dict):
            continue
        try:
            score = float(item.get("score", 0.0))
        except (TypeError, ValueError):
            continue
        if score < relative_cutoff and selected:
            continue
        selected.append(item)
        if len(selected) >= max_items:
            break

    return selected or [first]


def _extract_focus_terms(question: str) -> list[str]:
    lowered = question.strip().lower()
    match = re.search(
        r"(?:biaya\s+kuliah|kurikulum|jurusan|program\s+studi|prodi)\s+([a-z0-9\s\-]+)",
        lowered,
    )
    if match is None:
        return []

    phrase = match.group(1).strip()
    if phrase == "":
        return []

    stopwords = {
        "yang", "dan", "atau", "untuk", "di", "ke", "dengan", "tahun",
        "semester", "berapa", "apa", "adalah", "itu", "tersebut",
        "kelas", "karyawan", "reguler", "pagi", "malam", "sore",
        "program", "studi", "prodi", "jurusan", "s1", "d3", "d4",
        "teknik",
    }
    tokens = [
        token for token in re.split(r"[^a-z0-9]+", phrase)
        if len(token) >= 3 and token not in stopwords
    ]
    if not tokens:
        return []

    aliases: dict[str, list[str]] = {
        "informatika": ["informatika", "teknik informatika", "if", "ti"],
        "elektro": ["elektro", "teknik elektro", "te"],
        "psikologi": ["psikologi"],
        "manajemen": ["manajemen"],
        "akuntansi": ["akuntansi"],
        "hukum": ["hukum"],
        "kedokteran": ["kedokteran"],
    }

    selected_terms: list[str] = []
    phrase_norm = " ".join(tokens)
    for canonical, alias_list in aliases.items():
        if any(alias in lowered or alias in phrase_norm for alias in alias_list):
            selected_terms.append(canonical)

    if not selected_terms:
        # Pakai token paling informatif dari frasa jika tidak cocok kamus alias.
        selected_terms = list(dict.fromkeys(tokens[-2:]))

    return selected_terms


def _filter_sources_by_focus_terms(sources: list[dict], terms: list[str]) -> list[dict]:
    if not terms:
        return sources

    selected: list[dict] = []
    for item in sources:
        if not isinstance(item, dict):
            continue
        haystack = " ".join([
            str(item.get("title") or "").lower(),
            str(item.get("category") or "").lower(),
            str(item.get("text") or "").lower(),
        ])
        if any(term in haystack for term in terms):
            selected.append(item)

    return selected


def _build_contextual_question(question: str, history: list[dict] | None) -> str:
    if not history:
        return question

    lowered_question = question.strip().lower()
    referential_markers = [
        "yang tadi",
        "tadi",
        "itu",
        "tersebut",
        "datanya",
        "ringkas",
        "lanjut",
        "jelaskan lagi",
    ]

    # Hanya gunakan konteks history untuk pertanyaan lanjutan yang referensial.
    if not any(marker in lowered_question for marker in referential_markers):
        return question

    cleaned_history: list[str] = []
    for item in history[-6:]:
        if not isinstance(item, dict):
            continue
        role = str(item.get("role") or "").strip().lower()
        text = str(item.get("text") or "").strip()
        # Ambil konteks dari pertanyaan user saja agar topik jawaban AI sebelumnya
        # tidak mendominasi retrieval untuk pertanyaan baru.
        if role != "user" or text == "":
            continue
        cleaned_history.append(f"User: {text}")

    if not cleaned_history:
        return question

    # Ubah pertanyaan follow-up menjadi lebih berdiri sendiri untuk retrieval.
    return (
        "Gunakan konteks percakapan berikut untuk memahami maksud pertanyaan terakhir.\n"
        + "\n".join(cleaned_history)
        + f"\nPertanyaan terakhir: {question}"
    )


def _elapsed_seconds_since(value: datetime) -> float:
    if value.tzinfo is None:
        return (datetime.utcnow() - value).total_seconds()
    return (datetime.now(tz=UTC) - value.astimezone(UTC)).total_seconds()


def _is_past(value: datetime) -> bool:
    if value.tzinfo is None:
        return datetime.utcnow() > value
    return datetime.now(tz=UTC) > value.astimezone(UTC)


def _ensure_otp_cooldown(user: dict) -> None:
    otp_sent_at = user.get("otp_sent_at")
    if not otp_sent_at:
        return

    elapsed_seconds = _elapsed_seconds_since(otp_sent_at)
    cooldown_seconds = settings.otp_resend_cooldown_seconds
    if elapsed_seconds < cooldown_seconds:
        wait_seconds = int(cooldown_seconds - elapsed_seconds)
        raise HTTPException(status_code=429, detail=f"OTP baru bisa dikirim ulang dalam {wait_seconds} detik")


def _database_url() -> str:
    if settings.database_url != "":
        return settings.database_url

    if settings.db_database == "":
        return ""

    host = settings.db_host
    if settings.running_in_docker and host in {"localhost", "127.0.0.1"}:
        host = "host.docker.internal"

    username = quote_plus(settings.db_username)
    password = quote_plus(settings.db_password)

    return (
        f"postgresql://{username}:{password}"
        f"@{host}:{settings.db_port}/{settings.db_database}"
    )


def _check_database() -> DependencyHealthItem:
    start = time.perf_counter()
    database_url = _database_url()
    if database_url == "":
        latency_ms = int((time.perf_counter() - start) * 1000)
        return DependencyHealthItem(
            status="unconfigured",
            detail="database url not configured",
            latency_ms=latency_ms,
        )

    try:
        with connect(database_url) as conn:
            with conn.cursor() as cur:
                cur.execute("SELECT 1")
                cur.fetchone()
        latency_ms = int((time.perf_counter() - start) * 1000)
        return DependencyHealthItem(status="ok", latency_ms=latency_ms)
    except Exception as exc:
        latency_ms = int((time.perf_counter() - start) * 1000)
        return DependencyHealthItem(status="error", detail=str(exc), latency_ms=latency_ms)


def _check_http_dependency(url: str) -> DependencyHealthItem:
    start = time.perf_counter()
    try:
        response = httpx.get(url, timeout=5)
        latency_ms = int((time.perf_counter() - start) * 1000)
        if response.status_code < 400:
            return DependencyHealthItem(status="ok", latency_ms=latency_ms)
        return DependencyHealthItem(
            status="error",
            detail=f"http {response.status_code}",
            latency_ms=latency_ms,
        )
    except Exception as exc:
        latency_ms = int((time.perf_counter() - start) * 1000)
        return DependencyHealthItem(status="error", detail=str(exc), latency_ms=latency_ms)


def _check_smtp() -> DependencyHealthItem:
    import smtplib

    start = time.perf_counter()

    try:
        with smtplib.SMTP(settings.mail_host, settings.mail_port, timeout=5):
            pass
        latency_ms = int((time.perf_counter() - start) * 1000)
        return DependencyHealthItem(status="ok", latency_ms=latency_ms)
    except Exception as exc:
        latency_ms = int((time.perf_counter() - start) * 1000)
        return DependencyHealthItem(status="error", detail=str(exc), latency_ms=latency_ms)


@app.on_event("startup")
def startup() -> None:
    setup_chat_table()
    setup_applicant_table()
    setup_admission_table()


@app.get("/health", response_model=HealthResponse)
def health_check() -> HealthResponse:
    return HealthResponse(
        status="ok",
        embedding_model=settings.embedding_model,
        llm_model=settings.ollama_model,
    )


@app.get("/health/dependencies", response_model=DependencyHealthResponse)
def dependency_health_check() -> DependencyHealthResponse:
    dependencies = {
        "database": _check_database(),
        "qdrant": _check_http_dependency(f"{settings.qdrant_url.rstrip('/')}/collections"),
        "ollama": _check_http_dependency(f"{settings.ollama_url.rstrip('/')}/api/tags"),
        "smtp": _check_smtp(),
    }

    status = "ok" if all(item.status == "ok" for item in dependencies.values()) else "degraded"

    return DependencyHealthResponse(status=status, dependencies=dependencies)


@app.post("/ingest")
def ingest(payload: IngestRequest, _: None = Depends(verify_ingest_token)) -> dict:
    try:
        result = ingest_document(
            document_id=payload.document_id,
            title=payload.title,
            category=payload.category,
            source_url=payload.source_url,
        )
        invalidate_faq_cache_namespace()
        return result
    except FileNotFoundError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"Ingestion failed: {exc}") from exc


@app.post("/chat", response_model=ChatResponse)
async def chat(
    payload: ChatRequest,
    request: Request,
    _: None = Depends(verify_chat_token),
) -> ChatResponse:
    start = time.perf_counter()
    chat_rate_limiter.check(request)
    authenticated_user_id = get_optional_user_id_from_header(request.headers.get("authorization"))
    session_id = payload.session_id or str(uuid4())

    parsed_user_id: int | None = authenticated_user_id
    if parsed_user_id is None and payload.user_id and payload.user_id.isdigit():
        parsed_user_id = int(payload.user_id)

    contextual_question = _build_contextual_question(payload.question, payload.history)
    use_faq_cache = not bool(payload.history)
    focus_terms = _extract_focus_terms(payload.question)

    is_guest = parsed_user_id is None or payload.user_type == "guest"

    access_policy = get_active_policy()
    restricted_keywords = [
        item.strip().lower()
        for item in (access_policy.get("guest_restricted_keywords") or "").split(',')
        if item.strip()
    ]

    if not restricted_keywords:
        restricted_keywords = DEFAULT_GUEST_RESTRICTED_KEYWORDS

    policy_token = (
        f"allow_guest:{int(bool(access_policy.get('allow_guest_chat', True)))}"
        f"|guest_general_only:{int(bool(access_policy.get('enforce_guest_general_only', True)))}"
        f"|restricted_keywords:{(access_policy.get('guest_restricted_keywords') or '').strip().lower()}"
    )
    audience = "guest" if is_guest else "student"

    guest_notice = access_policy.get("guest_notice") or (
        "Fitur pendaftaran test masuk hanya tersedia untuk pengguna yang login. "
        "Silakan login/register terlebih dahulu. Untuk mode tamu, Anda bisa menanyakan informasi umum "
        "seperti jurusan, biaya kuliah, kurikulum, dan beasiswa."
    )
    restricted_guest_answer = settings.unknown_answer_text if settings.kb_only_mode else guest_notice

    if is_guest and not access_policy.get("allow_guest_chat", True):
        return ChatResponse(answer=restricted_guest_answer, sources=[], session_id=session_id, conversation_id=None)

    if is_guest and access_policy.get("enforce_guest_general_only", True) and _is_guest_restricted_question(payload.question, restricted_keywords):
        if not settings.kb_only_mode:
            answer = restricted_guest_answer
            return ChatResponse(answer=answer, sources=[], session_id=session_id, conversation_id=None)

    if settings.enable_nonsense_filter and _is_nonsense_question(payload.question):
        answer = settings.unknown_answer_text
        conversation_id: int | None = None
        if not is_guest:
            response_time_ms = int((time.perf_counter() - start) * 1000)
            conversation_id = insert_chat_log(
                session_id=session_id,
                user_type="student",
                user_id=parsed_user_id,
                question=payload.question,
                retrieved_context="",
                answer=answer,
                embedding_model=settings.embedding_model,
                llm_model=settings.ollama_model,
                response_time_ms=response_time_ms,
                retrieved_documents=0,
                confidence_score=None,
            )
        return ChatResponse(answer=answer, sources=[], session_id=session_id, conversation_id=conversation_id)

    cached = read_faq_cache(payload.question, audience, policy_token) if use_faq_cache else None
    if cached is not None:
        answer = str(cached.get("answer", settings.unknown_answer_text))
        sources = cached.get("sources") or []
        if not isinstance(sources, list):
            sources = []
        sources = _select_display_sources(sources)
        sources = _filter_sources_by_focus_terms(sources, focus_terms)
        if focus_terms and not sources:
            cached = None

    if cached is not None:
        if settings.kb_only_mode and _looks_unknown_answer(answer) and _has_high_confidence_source(sources):
            answer = _grounded_fallback_from_sources(sources)

        response_time_ms = int((time.perf_counter() - start) * 1000)
        conversation_id: int | None = None
        if not is_guest:
            context_chunks = [str(item.get("text", "")) for item in sources if isinstance(item, dict) and item.get("text")]
            retrieved_context = "\n\n---\n\n".join(context_chunks)
            confidence_score = None
            if sources and isinstance(sources[0], dict):
                top_score = sources[0].get("score")
                if isinstance(top_score, (float, int)):
                    confidence_score = round(float(top_score), 2)

            conversation_id = insert_chat_log(
                session_id=session_id,
                user_type="student",
                user_id=parsed_user_id,
                question=payload.question,
                retrieved_context=retrieved_context,
                answer=answer,
                embedding_model=settings.embedding_model,
                llm_model=settings.ollama_model,
                response_time_ms=response_time_ms,
                retrieved_documents=len(sources),
                confidence_score=confidence_score,
            )

        return ChatResponse(answer=answer, sources=sources, session_id=session_id, conversation_id=conversation_id)

    sources = retrieve(question=contextual_question, top_k=settings.top_k)
    sources = _select_display_sources(sources)
    sources = _filter_sources_by_focus_terms(sources, focus_terms)
    context_chunks = [item.get("text", "") for item in sources if item.get("text")]

    confidence_score = round(float(sources[0].get("score", 0.0)), 2) if sources else None
    retrieved_context = "\n\n---\n\n".join(context_chunks)

    if not context_chunks:
        response_time_ms = int((time.perf_counter() - start) * 1000)
        answer = settings.unknown_answer_text
        if use_faq_cache:
            write_faq_cache(payload.question, audience, policy_token, {
                "answer": answer,
                "sources": [],
            })
        conversation_id: int | None = None
        if not is_guest:
            conversation_id = insert_chat_log(
                session_id=session_id,
                user_type="student",
                user_id=parsed_user_id,
                question=payload.question,
                retrieved_context="",
                answer=answer,
                embedding_model=settings.embedding_model,
                llm_model=settings.ollama_model,
                response_time_ms=response_time_ms,
                retrieved_documents=0,
                confidence_score=None,
            )
        return ChatResponse(answer=answer, sources=[], session_id=session_id, conversation_id=conversation_id)

    if settings.kb_only_mode and _is_low_confidence_sources(sources):
        response_time_ms = int((time.perf_counter() - start) * 1000)
        answer = settings.unknown_answer_text
        if use_faq_cache:
            write_faq_cache(payload.question, audience, policy_token, {
                "answer": answer,
                "sources": [],
            })
        conversation_id: int | None = None
        if not is_guest:
            conversation_id = insert_chat_log(
                session_id=session_id,
                user_type="student",
                user_id=parsed_user_id,
                question=payload.question,
                retrieved_context="",
                answer=answer,
                embedding_model=settings.embedding_model,
                llm_model=settings.ollama_model,
                response_time_ms=response_time_ms,
                retrieved_documents=0,
                confidence_score=confidence_score,
            )
        return ChatResponse(answer=answer, sources=[], session_id=session_id, conversation_id=conversation_id)

    answer = await generate_answer(contextual_question, context_chunks)
    if settings.kb_only_mode and _looks_unknown_answer(answer) and _has_high_confidence_source(sources):
        answer = _grounded_fallback_from_sources(sources)

    if use_faq_cache:
        write_faq_cache(payload.question, audience, policy_token, {
            "answer": answer,
            "sources": sources,
        })
    response_time_ms = int((time.perf_counter() - start) * 1000)
    conversation_id: int | None = None
    if not is_guest:
        conversation_id = insert_chat_log(
            session_id=session_id,
            user_type="student",
            user_id=parsed_user_id,
            question=payload.question,
            retrieved_context=retrieved_context,
            answer=answer,
            embedding_model=settings.embedding_model,
            llm_model=settings.ollama_model,
            response_time_ms=response_time_ms,
            retrieved_documents=len(sources),
            confidence_score=confidence_score,
        )
    
    answer = format_answer(answer)

    return ChatResponse(
        answer=answer,
        sources=sources,
        session_id=session_id,
        conversation_id=conversation_id,
    )


@app.get("/history/{session_id}", response_model=HistoryResponse)
def history(session_id: str, user_id: int = Depends(get_current_user_id)) -> HistoryResponse:
    items = get_session_history(session_id=session_id, user_id=user_id, limit=50)
    return HistoryResponse(session_id=session_id, items=items)


@app.post("/feedback")
def feedback(payload: FeedbackRequest, user_id: int = Depends(get_current_user_id)) -> dict:
    updated = set_feedback(payload.conversation_id, user_id, payload.is_helpful)
    if not updated:
        raise HTTPException(status_code=404, detail="Conversation not found")

    return {"status": "ok"}


@app.post("/auth/register", response_model=OtpStatusResponse)
def register(payload: UserAuthRequest) -> OtpStatusResponse:
    if not payload.name:
        raise HTTPException(status_code=422, detail="Name is required")

    email = payload.email.strip().lower()
    password_hash = hash_password(payload.password)
    existing = get_user_by_email(email)

    if existing and existing["email_verified_at"]:
        raise HTTPException(status_code=409, detail="Email already registered and verified")

    if existing and not existing["is_active"]:
        raise HTTPException(status_code=403, detail="User is inactive")

    if existing:
        _ensure_otp_cooldown(existing)

    if existing:
        user_id = existing["id"]
        update_user_password_name(user_id=user_id, name=payload.name.strip(), password_hash=password_hash)
    else:
        user_id = create_user(
            name=payload.name.strip(),
            email=email,
            password_hash=password_hash,
            registration_source="assistant",
        )

    otp_code = generate_otp_code()
    update_user_otp(
        user_id=user_id,
        otp_code_hash=hash_otp_code(otp_code),
        otp_expires_at=otp_expiration().isoformat(),
    )
    send_otp_email(email, otp_code)

    return OtpStatusResponse(status="otp_sent", message="OTP telah dikirim ke email Anda")


@app.post("/auth/verify-otp", response_model=AuthResponse)
def verify_otp(payload: OtpVerifyRequest) -> AuthResponse:
    email = payload.email.strip().lower()
    user = get_user_by_email(email)

    if not user:
        raise HTTPException(status_code=404, detail="User not found")

    if not user["otp_code_hash"] or not user["otp_expires_at"]:
        raise HTTPException(status_code=400, detail="OTP not found, please request resend")

    if _is_past(user["otp_expires_at"]):
        raise HTTPException(status_code=400, detail="OTP expired")

    if hash_otp_code(payload.otp_code) != user["otp_code_hash"]:
        raise HTTPException(status_code=400, detail="Invalid OTP")

    verify_user_email(user["id"])
    token = create_access_token(user_id=user["id"], email=user["email"])

    return AuthResponse(
        access_token=token,
        user=AuthUser(id=user["id"], name=user["name"], email=user["email"]),
    )


@app.post("/auth/resend-otp", response_model=OtpStatusResponse)
def resend_otp(payload: OtpRequest) -> OtpStatusResponse:
    email = payload.email.strip().lower()
    user = get_user_by_email(email)

    if not user:
        raise HTTPException(status_code=404, detail="User not found")

    if user["email_verified_at"]:
        raise HTTPException(status_code=400, detail="Email already verified")

    _ensure_otp_cooldown(user)

    otp_code = generate_otp_code()
    update_user_otp(
        user_id=user["id"],
        otp_code_hash=hash_otp_code(otp_code),
        otp_expires_at=otp_expiration().isoformat(),
    )
    send_otp_email(email, otp_code)

    return OtpStatusResponse(status="otp_sent", message="OTP dikirim ulang ke email")


@app.post("/auth/admin/resend-otp", response_model=OtpStatusResponse)
def admin_resend_otp(payload: OtpRequest, _: None = Depends(verify_admin_token)) -> OtpStatusResponse:
    email = payload.email.strip().lower()
    user = get_user_by_email(email)

    if not user:
        raise HTTPException(status_code=404, detail="User not found")

    if user["email_verified_at"]:
        raise HTTPException(status_code=400, detail="Email already verified")

    _ensure_otp_cooldown(user)

    otp_code = generate_otp_code()
    update_user_otp(
        user_id=user["id"],
        otp_code_hash=hash_otp_code(otp_code),
        otp_expires_at=otp_expiration().isoformat(),
    )
    send_otp_email(email, otp_code)

    return OtpStatusResponse(status="otp_sent", message="OTP dikirim ulang oleh admin")


@app.post("/auth/login", response_model=AuthResponse)
def login(payload: UserAuthRequest) -> AuthResponse:
    user = get_user_by_email(payload.email)
    if not user or not verify_password(payload.password, user["password_hash"]):
        raise HTTPException(status_code=401, detail="Invalid credentials")

    if not user["is_active"]:
        raise HTTPException(status_code=403, detail="User is inactive")

    if not user["email_verified_at"]:
        raise HTTPException(status_code=403, detail="Email belum terverifikasi. Silakan verifikasi OTP dulu")

    token = create_access_token(user_id=user["id"], email=user["email"])
    return AuthResponse(
        access_token=token,
        user=AuthUser(id=user["id"], name=user["name"], email=user["email"]),
    )


@app.get("/auth/me", response_model=AuthUser)
def me(user_id: int = Depends(get_current_user_id)) -> AuthUser:
    user = get_user_by_id(user_id)
    if not user:
        raise HTTPException(status_code=404, detail="User not found")

    return AuthUser(id=user["id"], name=user["name"], email=user["email"])


@app.get("/conversations", response_model=ConversationListResponse)
def conversations(user_id: int = Depends(get_current_user_id)) -> ConversationListResponse:
    items = get_user_conversations(user_id=user_id)
    return ConversationListResponse(items=items)

@app.delete("/conversations/{session_id}")
def delete_conversation(session_id: str, user_id: int = Depends(get_current_user_id)) -> dict:
    deleted = delete_session_conversation(session_id=session_id, user_id=user_id)
    if deleted == 0:
        raise HTTPException(status_code=404, detail="Conversation not found")

    return {"status": "ok", "deleted": deleted}


@app.post("/admission/register", response_model=AdmissionRegistrationResponse)
def register_admission(
    payload: AdmissionRegistrationRequest,
    user_id: int = Depends(get_current_user_id),
) -> AdmissionRegistrationResponse:
    registration_id = create_registration(
        user_id=user_id,
        full_name=payload.full_name.strip(),
        phone=payload.phone.strip(),
        email=payload.email.strip().lower(),
        major_interest=payload.major_interest.strip(),
        school_origin=payload.school_origin.strip() if payload.school_origin else None,
        note=payload.note.strip() if payload.note else None,
    )

    return AdmissionRegistrationResponse(id=registration_id, status="submitted")
