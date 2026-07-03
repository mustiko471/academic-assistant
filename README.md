# Academic Assistant

Monorepo untuk aplikasi Academic Assistant dengan arsitektur:

1. `knowledge-base` (Laravel 13 + Filament 5) untuk admin upload dokumen basis pengetahuan.
2. `ai-api` (FastAPI) untuk pipeline RAG: ingest dokumen, embedding `bge-m3`, retrieval Qdrant, generation Qwen (Ollama).
3. `ai-web` (Next.js) untuk antarmuka chat calon mahasiswa.

## Use Case

Aplikasi dipakai calon mahasiswa untuk bertanya tentang:
- biaya kuliah
- daftar jurusan
- rekomendasi jurusan
- kurikulum
- informasi kampus lain yang sudah diupload admin

## Arsitektur Singkat

- Admin upload dokumen melalui Filament di `knowledge-base`.
- Observer Laravel memicu job `IngestDocumentToAiJob`.
- Job memanggil endpoint `POST /ingest` di `ai-api`.
- `ai-api` mengekstrak teks (`txt/pdf/docx`), chunking, embed dengan `BAAI/bge-m3`, lalu simpan vektor ke Qdrant.
- Calon mahasiswa chat via `ai-web` ke endpoint `POST /chat`.
- `ai-api` melakukan retrieval dari Qdrant lalu generate jawaban dengan model Qwen di Ollama.

## Kenapa Ringan Untuk MacBook Air 24/512

- LLM default: `qwen2.5:3b-instruct-q4_K_M` (quantized, cocok CPU/GPU laptop).
- Embedding memakai `fastembed` (ONNX runtime CPU-friendly).
- Qdrant dan Postgres via Docker image ringan.
- Dataset disarankan fokus ke dokumen teks prioritas dulu.

## Menjalankan AI Stack

1. Salin env:

```bash
cp ai-api/.env.example ai-api/.env
cp ai-web/.env.example ai-web/.env
```

2. Jalankan service:

```bash
docker compose up -d --build postgres qdrant ollama ai-api ai-web
```

3. Pull model Qwen di Ollama (sekali saja):

```bash
docker exec -it academic-ollama ollama pull qwen2.5:3b-instruct-q4_K_M
```

4. Cek health API:

```bash
curl http://localhost:8000/health
```

5. Buka web chat:

- `http://localhost:3000`

Halaman frontend:

- `/login` untuk login user
- `/register` untuk registrasi user
- `/chat` untuk antarmuka chat utama (gaya ChatGPT)

Mode penggunaan:

- Guest (tanpa login): bisa chat informasi umum (biaya kuliah, jurusan, kurikulum, beasiswa), tidak ada history tersimpan, dan tidak bisa kirim pendaftaran test masuk.
- Student (login): chat + riwayat percakapan + kirim pendaftaran test masuk.

Endpoint auth FastAPI:

- `POST /auth/register`
- `POST /auth/verify-otp`
- `POST /auth/resend-otp`
- `POST /auth/admin/resend-otp` (untuk tombol resend OTP di Filament)
- `POST /auth/login`
- `GET /auth/me`
- `GET /conversations`
- `GET /history/{session_id}`
- `POST /feedback`
- `POST /admission/register` (wajib login)

## OTP Dan Manage User Filament

- Registrasi Academic Assistant sekarang memakai OTP email.
- Data user registrasi langsung masuk ke tabel `users` Laravel, sehingga terlihat di menu Manage User Filament.
- Pada Manage User tersedia aksi `Resend OTP` untuk user sumber `assistant` yang belum verifikasi.
- Resend OTP memiliki cooldown (`OTP_RESEND_COOLDOWN_SECONDS`) untuk mencegah spam.
- Halaman View User menampilkan sumber registrasi, waktu kirim OTP terakhir, dan masa berlaku OTP.
- Set `AI_ASSISTANT_ADMIN_TOKEN` pada Laravel dan `API_ADMIN_TOKEN` pada FastAPI dengan nilai yang sama.

## Menu Pembatasan Guest/Login

- Filament memiliki menu `Settings > Access Policy`.
- Konfigurasi ini mengatur batasan guest (keyword terbatas, notice guest, allow/deny guest chat, dll) yang dibaca oleh FastAPI saat memproses chat.

## Integrasi Laravel Knowledge Base

Perubahan yang sudah dibuat di `knowledge-base`:

- Observer dokumen: `App\\Observers\\DocumentObserver`
- Queue job ingest: `App\\Jobs\\IngestDocumentToAiJob`
- Registrasi observer di `AppServiceProvider`
- Konfigurasi `services.ai_ingestion`

Tambahkan env pada `knowledge-base/.env`:

```bash
STORAGE_DISK=local
FILE_URL=http://localhost

AI_INGESTION_BASE_URL=http://localhost:8000
AI_INGESTION_TOKEN=
AI_INGESTION_TIMEOUT=20
AI_INGESTION_SOURCE_MODE=path
```

Lalu jalankan worker queue Laravel:

```bash
cd knowledge-base
php artisan queue:work
```

## Sinkronisasi Database FastAPI dari Laravel

`ai-api` otomatis membaca variabel `DB_*` dari `knowledge-base/.env` melalui `docker-compose.yml`.
Artinya Anda tidak perlu menduplikasi kredensial database secara manual.

Default logging chat FastAPI sekarang menulis langsung ke tabel Laravel `t_ai_conversations`.
Jika ingin override khusus di sisi FastAPI, isi `DATABASE_URL` di `ai-api/.env`.

## Catatan Produksi

- Endpoint `/ingest` sudah mendukung bearer token melalui `API_INGEST_TOKEN`.
- Endpoint `/chat` mendukung mode auth opsional lewat `REQUIRE_CHAT_AUTH` + `API_CHAT_TOKEN`.
- Rate limit chat per IP diatur oleh `CHAT_RATE_LIMIT_PER_MINUTE`.
- Riwayat chat otomatis tersimpan ke PostgreSQL table `ai_chat_logs` jika `DATABASE_URL` diisi.
- Tetap disarankan menambah guardrail prompt + moderation untuk jawaban publik.
