from qdrant_client import QdrantClient
from qdrant_client.models import Distance, PointStruct, VectorParams

from app.config import settings


client = QdrantClient(url=settings.qdrant_url)


def ensure_collection(vector_size: int) -> None:
    collections = [c.name for c in client.get_collections().collections]
    if settings.qdrant_collection in collections:
        return

    client.create_collection(
        collection_name=settings.qdrant_collection,
        vectors_config=VectorParams(size=vector_size, distance=Distance.COSINE),
    )


def upsert_chunks(points: list[PointStruct]) -> None:
    if not points:
        return

    client.upsert(collection_name=settings.qdrant_collection, points=points)


def query_context(vector: list[float], limit: int) -> list:
    collections = [c.name for c in client.get_collections().collections]
    if settings.qdrant_collection not in collections:
        return []

    return client.search(
        collection_name=settings.qdrant_collection,
        query_vector=vector,
        limit=limit,
        with_payload=True,
    )
