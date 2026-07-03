import hashlib
import json
from typing import Any

from redis import Redis

from app.config import settings

_client: Redis | None = None


def _redis_client() -> Redis:
    global _client

    if _client is None:
        _client = Redis(
            host=settings.redis_host,
            port=settings.redis_port,
            password=settings.redis_password or None,
            db=settings.redis_db,
            decode_responses=True,
            socket_connect_timeout=1,
            socket_timeout=1,
        )

    return _client


def _namespace_key() -> str:
    return f"{settings.faq_cache_prefix}:namespace"


def _cache_key(question: str, audience: str, policy_token: str, namespace: str) -> str:
    normalized = " ".join(question.strip().lower().split())
    payload = f"{audience}|{policy_token}|{settings.kb_only_mode}|{normalized}"
    digest = hashlib.sha256(payload.encode("utf-8")).hexdigest()
    return f"{settings.faq_cache_prefix}:{namespace}:{digest}"


def _namespace() -> str:
    client = _redis_client()
    namespace_key = _namespace_key()

    namespace = client.get(namespace_key)
    if namespace:
        return namespace

    # Bootstrap namespace once. If race happens, we can simply read again.
    client.setnx(namespace_key, "1")
    namespace = client.get(namespace_key)

    return namespace or "1"


def read_faq_cache(question: str, audience: str, policy_token: str) -> dict[str, Any] | None:
    if not settings.faq_cache_enabled:
        return None

    try:
        cache_key = _cache_key(question, audience, policy_token, _namespace())
        cached = _redis_client().get(cache_key)
        if not cached:
            return None

        decoded = json.loads(cached)
        return decoded if isinstance(decoded, dict) else None
    except Exception:
        return None


def write_faq_cache(question: str, audience: str, policy_token: str, payload: dict[str, Any]) -> None:
    if not settings.faq_cache_enabled:
        return

    try:
        cache_key = _cache_key(question, audience, policy_token, _namespace())
        _redis_client().setex(
            cache_key,
            max(int(settings.faq_cache_ttl_seconds), 1),
            json.dumps(payload, ensure_ascii=False),
        )
    except Exception:
        # Cache is an optimization layer and must never break chat flow.
        return


def invalidate_faq_cache_namespace() -> None:
    if not settings.faq_cache_enabled:
        return

    try:
        _redis_client().incr(_namespace_key())
    except Exception:
        return
