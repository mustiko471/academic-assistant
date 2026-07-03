# Docker Quickstart - Academic Assistant

## 1) Start semua service

```bash
cd /Users/mustikoaji/Workspace/Docker/academic-assistant
docker compose up -d
```

## 1.1) First run untuk Filament (wajib sekali)

```bash
docker compose exec -T kb-app php artisan migrate --force
docker compose exec -T kb-app php artisan db:seed --force
```

## 2) Update perubahan code

### Jika ubah `ai-api` (FastAPI)

```bash
docker compose up -d --build ai-api
```

### Jika ubah `ai-web` (Next.js)

```bash
docker compose up -d --build ai-web
```

### Jika ubah `knowledge-base` (Filament / Laravel)

```bash
docker compose up -d --build kb-app kb-web kb-worker
```

### Jika ubah Docker Compose atau service infra (mis. redis)

```bash
docker compose up -d --build
```

## 3) Cek status dan logs

```bash
docker compose ps
```

```bash
docker compose logs -f ai-api
```

```bash
docker compose logs -f ai-web
```

```bash
docker compose logs -f kb-worker
```

## 4) Stop / restart

```bash
docker compose stop
```

```bash
docker compose restart ai-api
```

```bash
docker compose restart kb-worker
```

```bash
docker compose down
```

## 5) URL service

- AI API: http://localhost:8000
- Health dependencies: http://localhost:8000/health/dependencies
- AI Web: http://localhost:3000
- Filament / Laravel (Docker): http://localhost:8088
- Qdrant: http://localhost:6333
- Ollama: http://localhost:11434
- Redis: localhost:6379
- Filament/Laravel (sesuai setup lokal): https://acadmic-assistent.test

## 6) Docker Desktop button

- Tombol Start/Stop di Docker Desktop boleh dipakai untuk menyalakan/mematikan container.
- Untuk memastikan perubahan code/dependency benar-benar ter-update, tetap gunakan command terminal dengan `--build`.

## 7) Workflow harian yang direkomendasikan

```bash
cd /Users/mustikoaji/Workspace/Docker/academic-assistant
docker compose up -d
docker compose up -d --build ai-api
```

Gunakan langkah kedua hanya saat ada perubahan di ai-api.
