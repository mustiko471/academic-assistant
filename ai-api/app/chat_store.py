from urllib.parse import quote_plus

from psycopg import connect

from app.config import settings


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
    return f"postgresql://{username}:{password}@{host}:{settings.db_port}/{settings.db_database}"


def setup_chat_table() -> None:
    # Laravel migration already creates the table; keep this as a no-op hook.
    return


def insert_chat_log(
    session_id: str,
    user_type: str,
    user_id: int | None,
    question: str,
    retrieved_context: str,
    answer: str,
    embedding_model: str,
    llm_model: str,
    response_time_ms: int,
    retrieved_documents: int,
    confidence_score: float | None,
) -> int | None:
    database_url = _database_url()
    if database_url == "":
        return None

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                INSERT INTO t_ai_conversations (
                    session_id,
                    user_type,
                    user_id,
                    question,
                    retrieved_context,
                    answer,
                    embedding_model,
                    llm_model,
                    response_time_ms,
                    retrieved_documents,
                    confidence_score,
                    created_at,
                    updated_at
                )
                VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, NOW(), NOW())
                RETURNING id
                """
                ,
                (
                    session_id,
                    user_type,
                    user_id,
                    question,
                    retrieved_context,
                    answer,
                    embedding_model,
                    llm_model,
                    response_time_ms,
                    retrieved_documents,
                    confidence_score,
                ),
            )
            inserted_id = cur.fetchone()[0]
        conn.commit()
    return inserted_id


def get_session_history(session_id: str, user_id: int, limit: int = 20) -> list[dict]:
    database_url = _database_url()
    if database_url == "":
        return []

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT id, question, answer, created_at
                FROM t_ai_conversations
                WHERE session_id = %s AND user_id = %s
                ORDER BY created_at ASC
                LIMIT %s
                """,
                (session_id, user_id, limit),
            )
            rows = cur.fetchall()

    return [
        {
            "id": row[0],
            "question": row[1],
            "answer": row[2],
            "created_at": row[3].isoformat(),
        }
        for row in rows
    ]


def set_feedback(conversation_id: int, user_id: int, is_helpful: bool) -> bool:
    database_url = _database_url()
    if database_url == "":
        return False

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                UPDATE t_ai_conversations
                SET is_helpful = %s, updated_at = NOW()
                WHERE id = %s AND user_id = %s
                """,
                (is_helpful, conversation_id, user_id),
            )
            updated = cur.rowcount > 0
        conn.commit()

    return updated


def get_user_conversations(user_id: int, limit: int = 40) -> list[dict]:
    database_url = _database_url()
    if database_url == "":
        return []

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT
                    session_id,
                    MIN(question) AS title,
                    MAX(created_at) AS last_message_at
                FROM t_ai_conversations
                WHERE user_id = %s
                GROUP BY session_id
                ORDER BY last_message_at DESC
                LIMIT %s
                """,
                (user_id, limit),
            )
            rows = cur.fetchall()

    return [
        {
            "session_id": str(row[0]),
            "title": (row[1] or "Percakapan baru")[:80],
            "last_message_at": row[2].isoformat(),
        }
        for row in rows
    ]


def delete_session_conversation(session_id: str, user_id: int) -> int:
    database_url = _database_url()
    if database_url == "":
        return 0

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                DELETE FROM t_ai_conversations
                WHERE session_id = %s AND user_id = %s
                """,
                (session_id, user_id),
            )
            deleted = cur.rowcount
        conn.commit()

    return deleted
