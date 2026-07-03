import hashlib
import logging
import random
import smtplib
from datetime import UTC, datetime, timedelta
from email.message import EmailMessage

from app.config import settings


logger = logging.getLogger(__name__)


def generate_otp_code() -> str:
    return f"{random.randint(0, 999999):06d}"


def hash_otp_code(otp_code: str) -> str:
    return hashlib.sha256(otp_code.encode("utf-8")).hexdigest()


def otp_expiration() -> datetime:
    return datetime.now(tz=UTC) + timedelta(minutes=settings.otp_exp_minutes)


def send_otp_email(recipient_email: str, otp_code: str) -> None:
    message = EmailMessage()
    message["Subject"] = "Kode OTP Academic Assistant"
    message["From"] = f"{settings.mail_from_name} <{settings.mail_from_address}>"
    message["To"] = recipient_email
    message.set_content(
        (
            "Halo,\n\n"
            "Kode OTP verifikasi akun Anda adalah: "
            f"{otp_code}\n\n"
            f"OTP berlaku {settings.otp_exp_minutes} menit.\n"
            "Jika Anda tidak merasa mendaftar, abaikan email ini."
        )
    )

    try:
        with smtplib.SMTP(settings.mail_host, settings.mail_port, timeout=20) as server:
            if settings.mail_use_tls:
                server.starttls()

            if settings.mail_username:
                server.login(settings.mail_username, settings.mail_password)

            server.send_message(message)
    except OSError:
        if settings.app_env.lower() != "production":
            logger.warning(
                "SMTP unavailable, OTP fallback enabled for %s. OTP code: %s",
                recipient_email,
                otp_code,
            )
            return
        raise
