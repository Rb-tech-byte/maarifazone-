# Maarifazone Sovereign Media Platform (RustFS + FFmpeg HLS + Cloudflare R2)

Self-hosted, 100% Apache-2.0 media storage, AES-128 adaptive HLS video transcoding (`360p` / `480p` / `720p`), and optional Cloudflare R2 edge mirroring for **Maarifazone**.

Instructors and Admins never see or configure storage buckets, URLs, or credentials — they simply upload videos, PDFs, slide decks, and downloadable materials in the Course Builder while Laravel coordinates RustFS, FFmpeg, and R2 behind the scenes.

---

## Stack Services

| Service | Container | Port(s) | Purpose |
|---|---|---|---|
| `rustfs` | `maarifazone-rustfs` | `9000` (S3 API), `9001` (Built-in Console) | Apache-2.0 S3-compatible object storage (`rustfs/rustfs:1.0.7`) |
| `bucket-bootstrap` | `maarifazone-bucket-bootstrap` | — | Creates `maarifazone-raw`, `maarifazone-hls`, and `maarifazone-docs` buckets on first boot |
| `ffmpeg-worker` | `maarifazone-ffmpeg-worker` | `9005` (Internal HTTP API) | Transcodes raw videos to AES-128 encrypted multi-bitrate HLS, uploads to RustFS, mirrors to Cloudflare R2, and calls Laravel's signed webhook |
| `custom-console` *(profile: `custom-console`)* | `maarifazone-rustfs-console` | `9003` | Optional customized RustFS Console built from cloned source (`sources/console`) |
| `mcp` *(profile: `mcp`)* | `maarifazone-rustfs-mcp` | `9002` | Optional RustFS MCP Server built from cloned source (`sources/mcp`) for AI ops & bucket health inspection |

---

## Quick Start (Local Docker Desktop or Production Media VPS)

1. **Create `.env` from template**:
   ```powershell
   Copy-Item docker\media-platform\.env.example docker\media-platform\.env
   ```
   Edit `docker/media-platform/.env` to set strong secrets for `RUSTFS_ACCESS_KEY`, `RUSTFS_SECRET_KEY`, `MEDIA_WORKER_TOKEN`, and `MEDIA_WEBHOOK_SECRET` (and match them in Maarifazone's root `.env`).

2. **Start Core Services (RustFS + Buckets + FFmpeg HLS Worker)**:
   ```powershell
   docker compose -f docker/media-platform/docker-compose.yml up -d --build
   ```

3. **Verify Health**:
   - **FFmpeg Worker Health**: `http://127.0.0.1:9005/health`
   - **RustFS S3 API**: `http://127.0.0.1:9000`
   - **RustFS Web Console**: `http://127.0.0.1:9001`

4. **Optional: Custom-Branded Maarifazone Console (`:9003`) & MCP Server (`:9002`)**:
   - The Maarifazone brand theme (`Midnight Slate #0f172a`, `Deep Slate #1e293b`, `Warm Amber #f99f1e`, Maarifazone logos & favicon) lives in `docker/media-platform/branding/console/`.
   - Full audited source snapshots for `console` and `mcp` (with upstream `.git` stripped) are tracked on the dedicated **`media-platform-suite`** branch for independent release control.
   - To build & run locally:
     ```powershell
     docker compose -f docker/media-platform/docker-compose.yml --profile custom-console --profile mcp up -d --build
     ```
   - Custom Console URL: `http://127.0.0.1:9003/rustfs/console/`
   - MCP Server HTTP Gateway: `http://127.0.0.1:9002/health` (`GET /tools`, `POST /mcp`)

---

## Production Release Control (Pull Exclusively from Maarifazone GHCR)

GitHub Actions workflow [`.github/workflows/media-images.yml`](../../.github/workflows/media-images.yml) builds and publishes all 4 controlled Docker images directly to **`ghcr.io/rb-tech-byte/`**:

- `ghcr.io/rb-tech-byte/maarifazone-rustfs:1.0.7`
- `ghcr.io/rb-tech-byte/maarifazone-ffmpeg-worker:1.0.0`
- `ghcr.io/rb-tech-byte/maarifazone-media-console:1.0.0`
- `ghcr.io/rb-tech-byte/maarifazone-media-mcp:1.0.0`

On your production Media VPS, deploy **without ever touching upstream Git or upstream Docker Hub**:
```bash
docker login ghcr.io -u Rb-tech-byte
docker compose -f docker/media-platform/docker-compose.prod.yml pull
docker compose -f docker/media-platform/docker-compose.prod.yml up -d
```

---

## Cloudflare R2 Edge Mirroring (Optional)

Set the following in both `docker/media-platform/.env` and Maarifazone's root `.env` to enable zero-egress global delivery:

```env
R2_ENABLED=true
R2_ACCOUNT_ID=your-cloudflare-account-id
R2_ENDPOINT=https://your-cloudflare-account-id.r2.cloudflarestorage.com
R2_ACCESS_KEY_ID=your-r2-access-key
R2_SECRET_ACCESS_KEY=your-r2-secret-key
R2_BUCKET_HLS=maarifazone-hls
R2_BUCKET_DOCS=maarifazone-docs
```

When `R2_ENABLED=false`, Maarifazone serves encrypted HLS segments and private PDFs directly from RustFS (or private local storage if Docker is offline).

