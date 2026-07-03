from pathlib import Path
import logging

from fastembed import TextEmbedding
from qdrant_client.models import PointStruct

from app.config import settings
from app.extractors import extract_text
from app.text_utils import chunk_text
from app.vector_store import ensure_collection, query_context, upsert_chunks


logger = logging.getLogger(__name__)
FALLBACK_EMBEDDING_MODEL = "sentence-transformers/paraphrase-multilingual-mpnet-base-v2"
_embedder: TextEmbedding | None = None


def _build_embedder() -> TextEmbedding:
    try:
        return TextEmbedding(model_name=settings.embedding_model)
    except ValueError:
        if settings.embedding_model == FALLBACK_EMBEDDING_MODEL:
            raise

        logger.warning(
            "Embedding model '%s' unsupported by fastembed, falling back to '%s'",
            settings.embedding_model,
            FALLBACK_EMBEDDING_MODEL,
        )
        return TextEmbedding(model_name=FALLBACK_EMBEDDING_MODEL)


def _get_embedder() -> TextEmbedding:
    global _embedder
    if _embedder is None:
        _embedder = _build_embedder()
    return _embedder


def _embedding_dimension() -> int:
    probe = list(_get_embedder().embed(["academic assistant"]))
    return len(probe[0])


def _to_file_path(source_url: str) -> Path:
    if source_url.startswith("file://"):
        source_url = source_url.replace("file://", "", 1)

    from_prefix = settings.source_path_from.strip()
    to_prefix = settings.source_path_to.strip()
    if from_prefix and to_prefix and source_url.startswith(from_prefix):
        source_url = source_url.replace(from_prefix, to_prefix, 1)

    # Laravel on host may send absolute paths like */storage/app/* while ai-api reads /data/storage/*.
    if source_url.startswith("/") and "/storage/app/" in source_url and to_prefix:
        tail = source_url.split("/storage/app/", 1)[1]
        source_url = f"{to_prefix.rstrip('/')}/{tail.lstrip('/')}"

    return Path(source_url)


def ingest_document(document_id: int, title: str, category: str | None, source_url: str) -> dict:
    path = _to_file_path(source_url)
    if not path.exists():
        raise FileNotFoundError(f"Document not found: {path}")

    content = extract_text(path)
    chunks = chunk_text(
        content,
        max_chars=settings.max_chars_per_chunk,
        overlap=settings.chunk_overlap,
    )

    if not chunks:
        return {"document_id": document_id, "chunk_count": 0}

    vectors = list(_get_embedder().embed(chunks))
    ensure_collection(_embedding_dimension())

    points: list[PointStruct] = []
    for idx, (text, vector) in enumerate(zip(chunks, vectors)):
        point_id = int(f"{document_id}{idx:04d}")
        points.append(
            PointStruct(
                id=point_id,
                vector=vector.tolist(),
                payload={
                    "document_id": document_id,
                    "title": title,
                    "category": category,
                    "chunk_index": idx,
                    "text": text,
                    "source_url": source_url,
                },
            )
        )

    upsert_chunks(points)
    return {"document_id": document_id, "chunk_count": len(points)}


def retrieve(question: str, top_k: int) -> list[dict]:
    try:
        query_vector = list(_get_embedder().embed([question]))[0].tolist()
        hits = query_context(query_vector, top_k)
    except Exception as exc:
        logger.warning("Failed to retrieve context, returning empty results: %s", exc)
        return []

    return [
        {
            "score": item.score,
            "document_id": item.payload.get("document_id"),
            "title": item.payload.get("title"),
            "category": item.payload.get("category"),
            "text": item.payload.get("text"),
            "source_url": item.payload.get("source_url"),
        }
        for item in hits
    ]
