<?php

/**
 * Maarifazone Sovereign Media Vault Configuration
 *
 * Centralizes RustFS primary storage, FFmpeg AES-128 HLS transcoding worker,
 * Cloudflare R2 edge mirroring, and private local fallback settings.
 *
 * @author Renatus Bernardo
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Active Storage Driver Mode
    |--------------------------------------------------------------------------
    | Supported: 'auto', 'rustfs', 'rustfs_r2', 'local'
    | - 'auto':      Uses RustFS (+ R2 if enabled) when reachable, seamlessly
    |                falling back to private 'media_local' disk when offline.
    | - 'rustfs':    Self-hosted RustFS primary storage.
    | - 'rustfs_r2': Self-hosted RustFS master + Cloudflare R2 zero-egress edge.
    | - 'local':     Private local vault only (no external object storage).
    */
    'driver' => env('MEDIA_STORAGE_DRIVER', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Upload & Chunking Controls
    |--------------------------------------------------------------------------
    */
    'chunk_size_bytes' => (int) env('MEDIA_CHUNK_SIZE_BYTES', 1536 * 1024), // 1.5 MB chunks (safely under cPanel 2M PHP upload_max_filesize)
    'max_video_size_bytes' => (int) env('MEDIA_MAX_VIDEO_SIZE_BYTES', 2 * 1024 * 1024 * 1024), // 2 GB
    'max_document_size_bytes' => (int) env('MEDIA_MAX_DOCUMENT_SIZE_BYTES', 200 * 1024 * 1024), // 200 MB
    'signed_url_ttl_minutes' => (int) env('MEDIA_SIGNED_URL_TTL_MINUTES', 15),
    'hls_segment_ttl_minutes' => (int) env('MEDIA_HLS_SEGMENT_TTL_MINUTES', 120),

    'allowed_video_extensions' => ['mp4', 'webm', 'mov', 'm4v', 'mkv'],
    'allowed_pdf_extensions' => ['pdf'],
    'allowed_ppt_extensions' => ['ppt', 'pptx', 'odp', 'key', 'pdf'],
    'allowed_material_extensions' => [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'csv',
        'txt', 'md', 'zip', 'rar', '7z', 'epub', 'mp3', 'wav', 'm4a',
        'png', 'jpg', 'jpeg', 'webp',
    ],

    /*
    |--------------------------------------------------------------------------
    | Self-Hosted RustFS Primary Storage (Apache-2.0 S3 Compatible)
    |--------------------------------------------------------------------------
    */
    'rustfs' => [
        'endpoint' => rtrim((string) env('RUSTFS_ENDPOINT', 'http://127.0.0.1:9000'), '/'),
        'public_endpoint' => rtrim((string) env('RUSTFS_PUBLIC_ENDPOINT', env('RUSTFS_ENDPOINT', 'http://127.0.0.1:9000')), '/'),
        'console_url' => rtrim((string) env('RUSTFS_CONSOLE_URL', 'http://127.0.0.1:9001'), '/'),
        'mcp_url' => rtrim((string) env('RUSTFS_MCP_URL', 'http://127.0.0.1:9002'), '/'),
        'region' => env('RUSTFS_REGION', 'us-east-1'),
        'access_key' => env('RUSTFS_ACCESS_KEY', 'maarifazone_admin'),
        'secret_key' => env('RUSTFS_SECRET_KEY', 'maarifazone_secret_change_me'),
        'bucket_raw' => env('RUSTFS_BUCKET_RAW', 'maarifazone-raw'),
        'bucket_hls' => env('RUSTFS_BUCKET_HLS', 'maarifazone-hls'),
        'bucket_docs' => env('RUSTFS_BUCKET_DOCS', 'maarifazone-docs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | FFmpeg Adaptive HLS Transcoder Worker (AES-128 Encrypted)
    |--------------------------------------------------------------------------
    */
    'worker' => [
        'enabled' => filter_var(env('MEDIA_WORKER_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'url' => rtrim((string) env('MEDIA_WORKER_URL', 'http://127.0.0.1:9005'), '/'),
        'token' => (string) env('MEDIA_WORKER_TOKEN', 'maarifazone_worker_token_change_me'),
        'webhook_secret' => (string) env('MEDIA_WEBHOOK_SECRET', 'maarifazone_webhook_secret_change_me'),
        'webhook_url' => env('MEDIA_WEBHOOK_URL', rtrim((string) env('APP_URL', 'http://localhost/maarifazone'), '/') . '/api/media/webhook/transcode-complete'),
        'timeout_seconds' => (int) env('MEDIA_WORKER_TIMEOUT', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cloudflare R2 Zero-Egress Global Edge Storage & Basin Iceberg Catalog
    |--------------------------------------------------------------------------
    */
    'r2' => [
        'enabled' => filter_var(env('CLOUDFLARE_R2_ENABLED', env('R2_ENABLED', false)), FILTER_VALIDATE_BOOLEAN),
        'account_id' => env('CLOUDFLARE_ACCOUNT_ID', env('R2_ACCOUNT_ID', '')),
        'endpoint' => rtrim((string) env('CLOUDFLARE_R2_ENDPOINT', env('R2_ENDPOINT', '')), '/'),
        'public_domain' => rtrim((string) env('CLOUDFLARE_R2_PUBLIC_URL', env('R2_PUBLIC_DOMAIN', '')), '/'),
        'access_key' => env('CLOUDFLARE_R2_ACCESS_KEY_ID', env('R2_ACCESS_KEY_ID', '')),
        'secret_key' => env('CLOUDFLARE_R2_SECRET_ACCESS_KEY', env('R2_SECRET_ACCESS_KEY', '')),
        'bucket_hls' => env('CLOUDFLARE_R2_BUCKET', env('R2_BUCKET_HLS', 'maarifa23')),
        'bucket_docs' => env('CLOUDFLARE_R2_BUCKET', env('R2_BUCKET_DOCS', 'maarifa23')),
        'catalog_uri' => rtrim((string) env('CLOUDFLARE_R2_CATALOG_URI', env('R2_CATALOG_URI', '')), '/'),
        'warehouse' => (string) env('CLOUDFLARE_R2_WAREHOUSE', env('R2_WAREHOUSE', '')),
    ],
];

