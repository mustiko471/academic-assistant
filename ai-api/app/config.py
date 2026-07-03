from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    app_name: str = "academic-assistant-ai-api"
    app_env: str = "development"
    app_port: int = 8000

    qdrant_url: str = "http://localhost:6333"
    qdrant_collection: str = "academic_kb"
    embedding_model: str = "BAAI/bge-m3"

    ollama_url: str = "http://localhost:11434"
    ollama_model: str = "qwen2.5:3b-instruct-q4_K_M"

    top_k: int = 4
    max_chars_per_chunk: int = 900
    chunk_overlap: int = 120
    source_path_from: str = ""
    source_path_to: str = ""
    api_ingest_token: str = ""
    api_chat_token: str = ""
    require_chat_auth: bool = False
    chat_rate_limit_per_minute: int = 20
    database_url: str = ""
    db_host: str = "localhost"
    db_port: int = 5432
    db_database: str = ""
    db_username: str = ""
    db_password: str = ""
    running_in_docker: bool = False
    jwt_secret: str = "please-change-me"
    jwt_exp_minutes: int = 1440
    otp_exp_minutes: int = 10
    otp_resend_cooldown_seconds: int = 60
    api_admin_token: str = ""

    mail_host: str = "localhost"
    mail_port: int = 1025
    mail_username: str = ""
    mail_password: str = ""
    mail_from_address: str = "no-reply@example.com"
    mail_from_name: str = "Academic Assistant"
    mail_use_tls: bool = False

    unknown_answer_text: str = (
        "Maaf, saya belum tahu jawabannya berdasarkan data yang tersedia saat ini. "
        "Silakan tanyakan ulang dengan topik akademik yang lebih spesifik atau hubungi admin kampus."
    )
    kb_only_mode: bool = True
    guardrail_profile: str = "balanced"
    min_context_score: float = 0.35
    enable_nonsense_filter: bool = True
    nonsense_symbol_ratio_threshold: float = 0.45
    nonsense_digit_ratio_threshold: float = 0.60

    redis_host: str = "localhost"
    redis_port: int = 6379
    redis_password: str = ""
    redis_db: int = 0

    faq_cache_enabled: bool = True
    faq_cache_ttl_seconds: int = 300
    faq_cache_prefix: str = "ai-faq-cache"

    model_config = SettingsConfigDict(env_file=".env", env_file_encoding="utf-8", case_sensitive=False)


settings = Settings()
