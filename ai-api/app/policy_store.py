from psycopg import connect

from app.chat_store import _database_url


DEFAULT_GUEST_NOTICE = (
    "Untuk mode tamu, Anda dapat menanyakan informasi umum seperti jurusan, biaya kuliah, "
    "kurikulum, dan beasiswa. Untuk pendaftaran test masuk, silakan login terlebih dahulu."
)


def get_active_policy() -> dict:
    database_url = _database_url()
    if database_url == "":
        return {
            "allow_guest_chat": True,
            "enforce_guest_general_only": True,
            "allow_guest_feedback": False,
            "allow_guest_history": False,
            "allow_guest_admission": False,
            "guest_restricted_keywords": "",
            "guest_notice": DEFAULT_GUEST_NOTICE,
        }

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT
                    allow_guest_chat,
                    enforce_guest_general_only,
                    allow_guest_feedback,
                    allow_guest_history,
                    allow_guest_admission,
                    guest_restricted_keywords,
                    guest_notice
                FROM c_access_policies
                WHERE is_active = TRUE AND deleted_at IS NULL
                ORDER BY updated_at DESC
                LIMIT 1
                """
            )
            row = cur.fetchone()

    if row is None:
        return {
            "allow_guest_chat": True,
            "enforce_guest_general_only": True,
            "allow_guest_feedback": False,
            "allow_guest_history": False,
            "allow_guest_admission": False,
            "guest_restricted_keywords": "",
            "guest_notice": DEFAULT_GUEST_NOTICE,
        }

    return {
        "allow_guest_chat": row[0],
        "enforce_guest_general_only": row[1],
        "allow_guest_feedback": row[2],
        "allow_guest_history": row[3],
        "allow_guest_admission": row[4],
        "guest_restricted_keywords": row[5] or "",
        "guest_notice": row[6] or DEFAULT_GUEST_NOTICE,
    }
