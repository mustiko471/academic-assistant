from pydantic import BaseModel, Field


class IngestRequest(BaseModel):
    document_id: int
    title: str
    category: str | None = None
    source_url: str


class ChatRequest(BaseModel):
    question: str = Field(min_length=5)
    user_id: str | None = None
    session_id: str | None = None
    user_type: str = "guest"
    history: list[dict[str, str]] | None = None


class ChatResponse(BaseModel):
    answer: str
    sources: list[dict]
    session_id: str
    conversation_id: int | None = None


class FeedbackRequest(BaseModel):
    conversation_id: int
    is_helpful: bool


class HistoryItem(BaseModel):
    id: int
    question: str
    answer: str
    created_at: str


class HistoryResponse(BaseModel):
    session_id: str
    items: list[HistoryItem]


class HealthResponse(BaseModel):
    status: str
    embedding_model: str
    llm_model: str


class DependencyHealthItem(BaseModel):
    status: str
    detail: str | None = None
    latency_ms: int | None = None


class DependencyHealthResponse(BaseModel):
    status: str
    dependencies: dict[str, DependencyHealthItem]


class UserAuthRequest(BaseModel):
    email: str
    password: str = Field(min_length=6)
    name: str | None = None


class AuthUser(BaseModel):
    id: int
    name: str
    email: str


class AuthResponse(BaseModel):
    access_token: str
    user: AuthUser


class OtpRequest(BaseModel):
    email: str


class OtpVerifyRequest(BaseModel):
    email: str
    otp_code: str = Field(min_length=6, max_length=6)


class OtpStatusResponse(BaseModel):
    status: str
    message: str


class ConversationItem(BaseModel):
    session_id: str
    title: str
    last_message_at: str


class ConversationListResponse(BaseModel):
    items: list[ConversationItem]


class AdmissionRegistrationRequest(BaseModel):
    full_name: str = Field(min_length=3)
    phone: str = Field(min_length=8)
    email: str
    major_interest: str = Field(min_length=2)
    school_origin: str | None = None
    note: str | None = None


class AdmissionRegistrationResponse(BaseModel):
    id: int
    status: str
