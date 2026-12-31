# AI Face Recognition Photo Finder

Three-service platform for secure, private face matching against indexed Google Drive photographs.

## Applications

- `photo-finder-frontend`: Next.js 16 Pages Router UI.
- `photo-finder-backend`: Laravel 12 REST API, PostgreSQL/pgvector, Redis queues, Sanctum auth, Google Drive OAuth.
- `face-recognition-service`: FastAPI and InsightFace detection/embedding service.

## Architecture

1. An administrator authenticates and grants read-only Google Drive access.
2. Laravel lists images in the selected private folder and queues each photo.
3. Queue workers download photos through the Google API and send them to FastAPI.
4. InsightFace produces 512-dimensional embeddings; Laravel stores metadata and embeddings.
5. A public user submits a selfie; FastAPI detects its face and Laravel performs pgvector cosine search.
6. Laravel returns only short-lived signed preview/download URLs. No external photo URL is exposed.

## Local setup

### Prerequisites

- PHP 8.2+, Composer
- Node.js 20.9+
- PostgreSQL 16+ with pgvector
- Redis
- Python 3.11+
- Google OAuth Web Application credentials

### Backend

```bash
cd photo-finder-backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan queue:work
php artisan serve --host=0.0.0.0 --port=8000
```

### Frontend

```bash
cd photo-finder-frontend
npm install
cp .env.example .env.local
npm run dev
```

### Face service

```bash
cd face-recognition-service
python -m venv .venv
.venv/bin/pip install -r requirements.txt
cp .env.example .env
uvicorn app.main:app --host 0.0.0.0 --port 8001
```

On Windows, activate the virtual environment with `.venv\Scripts\Activate.ps1`.

## Google OAuth

Create a Google OAuth Web Application and authorize the exact callback URL configured in `GOOGLE_REDIRECT_URI`. Enable the Google Drive API and request only read-only Drive access.

## Production notes

- Run migrations after enabling pgvector.
- Run Laravel queue workers under Supervisor/systemd.
- Terminate TLS at Nginx.
- Restrict CORS to the frontend domain.
- Encrypt OAuth tokens at rest and keep storage private.
- Apply upload limits and malware/content validation before production use.
- Run the InsightFace service behind internal-only network access.

## Validation

```bash
cd photo-finder-backend && php artisan test
cd photo-finder-frontend && npm run build
```
