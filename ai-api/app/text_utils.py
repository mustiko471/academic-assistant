def chunk_text(text: str, max_chars: int, overlap: int) -> list[str]:
    cleaned = " ".join(text.split())
    if not cleaned:
        return []

    chunks: list[str] = []
    start = 0
    text_len = len(cleaned)

    while start < text_len:
        end = min(start + max_chars, text_len)
        chunks.append(cleaned[start:end])
        if end == text_len:
            break
        start = max(0, end - overlap)

    return chunks
