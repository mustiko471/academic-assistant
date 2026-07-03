import time
from collections import defaultdict, deque

from fastapi import HTTPException, Request

from app.config import settings


class ChatRateLimiter:
    def __init__(self) -> None:
        self._hits: dict[str, deque[float]] = defaultdict(deque)

    def check(self, request: Request) -> None:
        limit = settings.chat_rate_limit_per_minute
        if limit <= 0:
            return

        client_ip = request.client.host if request.client else "unknown"
        now = time.time()
        one_minute_ago = now - 60

        bucket = self._hits[client_ip]
        while bucket and bucket[0] < one_minute_ago:
            bucket.popleft()

        if len(bucket) >= limit:
            raise HTTPException(status_code=429, detail="Too many requests")

        bucket.append(now)


chat_rate_limiter = ChatRateLimiter()
