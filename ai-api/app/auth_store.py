from psycopg import connect

from app.chat_store import _database_url


def setup_applicant_table() -> None:
    # User table is managed by Laravel migrations.
    return


def create_user(name: str, email: str, password_hash: str, registration_source: str = "assistant") -> int:
    database_url = _database_url()
    if database_url == "":
        raise RuntimeError("Database configuration is missing")

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                INSERT INTO users (
                    name,
                    email,
                    password,
                    is_active,
                    registration_source,
                    created_at,
                    updated_at
                )
                VALUES (%s, %s, %s, TRUE, %s, NOW(), NOW())
                RETURNING id
                """,
                (name, email.lower(), password_hash, registration_source),
            )
            user_id = cur.fetchone()[0]
        conn.commit()

    return user_id


def get_user_by_email(email: str) -> dict | None:
    database_url = _database_url()
    if database_url == "":
        return None

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT
                    id,
                    name,
                    email,
                    password,
                    email_verified_at,
                    is_active,
                    otp_code_hash,
                    otp_expires_at,
                    otp_sent_at,
                    registration_source
                FROM users
                WHERE email = %s AND deleted_at IS NULL
                LIMIT 1
                """,
                (email.lower(),),
            )
            row = cur.fetchone()

    if row is None:
        return None

    return {
        "id": row[0],
        "name": row[1],
        "email": row[2],
        "password_hash": row[3],
        "email_verified_at": row[4],
        "is_active": row[5],
        "otp_code_hash": row[6],
        "otp_expires_at": row[7],
        "otp_sent_at": row[8],
        "registration_source": row[9],
    }


def get_user_by_id(user_id: int) -> dict | None:
    database_url = _database_url()
    if database_url == "":
        return None

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT id, name, email
                FROM users
                WHERE id = %s AND deleted_at IS NULL
                LIMIT 1
                """,
                (user_id,),
            )
            row = cur.fetchone()

    if row is None:
        return None

    return {
        "id": row[0],
        "name": row[1],
        "email": row[2],
    }


def update_user_password_name(user_id: int, name: str, password_hash: str) -> None:
    database_url = _database_url()
    if database_url == "":
        return

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                UPDATE users
                SET name = %s, password = %s, updated_at = NOW()
                WHERE id = %s
                """,
                (name, password_hash, user_id),
            )
        conn.commit()


def update_user_otp(user_id: int, otp_code_hash: str, otp_expires_at: str) -> None:
    database_url = _database_url()
    if database_url == "":
        return

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                UPDATE users
                SET otp_code_hash = %s,
                    otp_expires_at = %s,
                    otp_sent_at = NOW(),
                    updated_at = NOW()
                WHERE id = %s
                """,
                (otp_code_hash, otp_expires_at, user_id),
            )
        conn.commit()


def verify_user_email(user_id: int) -> None:
    database_url = _database_url()
    if database_url == "":
        return

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                UPDATE users
                SET email_verified_at = NOW(),
                    otp_code_hash = NULL,
                    otp_expires_at = NULL,
                    updated_at = NOW()
                WHERE id = %s
                """,
                (user_id,),
            )
        conn.commit()


def get_user_by_id_with_otp(user_id: int) -> dict | None:
    database_url = _database_url()
    if database_url == "":
        return None

    with connect(database_url) as conn:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT
                    id,
                    name,
                    email,
                    email_verified_at,
                    otp_code_hash,
                    otp_expires_at,
                    is_active
                FROM users
                WHERE id = %s AND deleted_at IS NULL
                LIMIT 1
                """,
                (user_id,),
            )
            row = cur.fetchone()

    if row is None:
        return None

    return {
        "id": row[0],
        "name": row[1],
        "email": row[2],
        "email_verified_at": row[3],
        "otp_code_hash": row[4],
        "otp_expires_at": row[5],
        "is_active": row[6],
    }
