from psycopg import connect

from app.chat_store import _database_url


def setup_admission_table() -> None:
    database_url = _database_url()
    if database_url == "":
        return

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                CREATE TABLE IF NOT EXISTS t_admission_registrations (
                    id BIGSERIAL PRIMARY KEY,
                    user_id BIGINT NOT NULL,
                    full_name VARCHAR(160) NOT NULL,
                    phone VARCHAR(40) NOT NULL,
                    email VARCHAR(190) NOT NULL,
                    major_interest VARCHAR(160) NOT NULL,
                    school_origin VARCHAR(190) NULL,
                    note TEXT NULL,
                    status VARCHAR(40) NOT NULL DEFAULT 'submitted',
                    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
                    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
                )
                """
            )
        conn.commit()


def create_registration(
    user_id: int,
    full_name: str,
    phone: str,
    email: str,
    major_interest: str,
    school_origin: str | None,
    note: str | None,
) -> int:
    database_url = _database_url()
    if database_url == "":
        raise RuntimeError("Database configuration is missing")

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                INSERT INTO t_admission_registrations (
                    user_id,
                    full_name,
                    phone,
                    email,
                    major_interest,
                    school_origin,
                    note,
                    status,
                    created_at,
                    updated_at
                )
                VALUES (%s, %s, %s, %s, %s, %s, %s, 'submitted', NOW(), NOW())
                RETURNING id
                """,
                (
                    user_id,
                    full_name,
                    phone,
                    email.lower(),
                    major_interest,
                    school_origin,
                    note,
                ),
            )
            registration_id = cur.fetchone()[0]
        conn.commit()

    return registration_id
