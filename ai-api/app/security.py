from fastapi import Header, HTTPException

from app.config import settings


def _assert_token(actual: str | None, expected: str, endpoint_name: str) -> None:
    if expected == "":
        return

    if actual != expected:
        raise HTTPException(status_code=401, detail=f"Unauthorized for {endpoint_name}")


def verify_ingest_token(authorization: str | None = Header(default=None)) -> None:
    token = ""
    if authorization and authorization.lower().startswith("bearer "):
        token = authorization.split(" ", 1)[1].strip()

    _assert_token(token, settings.api_ingest_token, "ingest")


def verify_chat_token(authorization: str | None = Header(default=None)) -> None:
    if not settings.require_chat_auth:
        return

    token = ""
    if authorization and authorization.lower().startswith("bearer "):
        token = authorization.split(" ", 1)[1].strip()

    _assert_token(token, settings.api_chat_token, "chat")


def verify_admin_token(authorization: str | None = Header(default=None)) -> None:
    token = ""
    if authorization and authorization.lower().startswith("bearer "):
        token = authorization.split(" ", 1)[1].strip()

    _assert_token(token, settings.api_admin_token, "admin")
