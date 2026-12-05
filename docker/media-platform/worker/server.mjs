import http from 'node:http';
import fs from 'node:fs';
import fsp from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import crypto from 'node:crypto';
import { pipeline } from 'node:stream/promises';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import {
  S3Client,
  GetObjectCommand,
  PutObjectCommand,
  HeadBucketCommand,
  ListObjectsV2Command,
} from '@aws-sdk/client-s3';

const execFileAsync = promisify(execFile);

const PORT = Number(process.env.PORT || 9005);
const RUSTFS_ENDPOINT = process.env.RUSTFS_ENDPOINT || 'http://rustfs:9000';
const RUSTFS_ACCESS_KEY = process.env.RUSTFS_ACCESS_KEY || 'maarifazone_vault';
const RUSTFS_SECRET_KEY = process.env.RUSTFS_SECRET_KEY || 'MzVault2026SecureKey!';
const RUSTFS_REGION = process.env.RUSTFS_REGION || 'us-east-1';
const BUCKET_RAW = process.env.BUCKET_RAW || 'maarifazone-raw';
const BUCKET_HLS = process.env.BUCKET_HLS || 'maarifazone-hls';
const BUCKET_DOCS = process.env.BUCKET_DOCS || 'maarifazone-docs';

const R2_ENABLED = String(process.env.CLOUDFLARE_R2_ENABLED || process.env.R2_ENABLED || 'false').toLowerCase() === 'true';
const R2_ENDPOINT = (process.env.CLOUDFLARE_R2_ENDPOINT || process.env.R2_ENDPOINT || '').replace(/\/+$/, '');
const R2_ACCESS_KEY = process.env.CLOUDFLARE_R2_ACCESS_KEY_ID || process.env.R2_ACCESS_KEY_ID || '';
const R2_SECRET_KEY = process.env.CLOUDFLARE_R2_SECRET_ACCESS_KEY || process.env.R2_SECRET_ACCESS_KEY || '';
const R2_BUCKET = process.env.CLOUDFLARE_R2_BUCKET || process.env.R2_BUCKET_HLS || 'maarifa23';
const R2_REGION = process.env.CLOUDFLARE_R2_REGION || 'auto';
const HLS_SEGMENT_SECONDS = Math.max(2, Math.min(6, Number(process.env.HLS_SEGMENT_SECONDS || 2)));

const DEFAULT_WEBHOOK_URL = process.env.LARAVEL_WEBHOOK_URL || '';
const WEBHOOK_SECRET = process.env.MEDIA_WEBHOOK_SECRET || '';

const rustfsClient = new S3Client({
  region: RUSTFS_REGION,
  endpoint: RUSTFS_ENDPOINT,
  forcePathStyle: true,
  credentials: {
    accessKeyId: RUSTFS_ACCESS_KEY,
    secretAccessKey: RUSTFS_SECRET_KEY,
  },
});

const r2Client = (R2_ENABLED && R2_ENDPOINT && R2_ACCESS_KEY && R2_SECRET_KEY)
  ? new S3Client({
      region: R2_REGION,
      endpoint: R2_ENDPOINT,
      forcePathStyle: true,
      credentials: {
        accessKeyId: R2_ACCESS_KEY,
        secretAccessKey: R2_SECRET_KEY,
      },
    })
  : null;

function jsonResponse(res, status, data) {
  const body = JSON.stringify(data);
  res.writeHead(status, {
    'Content-Type': 'application/json',
    'Content-Length': Buffer.byteLength(body),
  });
  res.end(body);
}

async function readJsonBody(req) {
  const chunks = [];
  for await (const chunk of req) {
    chunks.push(chunk);
  }
  const raw = Buffer.concat(chunks).toString('utf8');
  return raw ? JSON.parse(raw) : {};
}

function verifySecret(req) {
  if (!WEBHOOK_SECRET) return true;
  const header = String(req.headers['x-media-worker-secret'] || '');
  const auth = String(req.headers['authorization'] || '');
  const bearer = auth.startsWith('Bearer ') ? auth.slice(7).trim() : '';
  return header === WEBHOOK_SECRET || bearer === WEBHOOK_SECRET;
}

async function postWebhook(url, payload) {
  if (!url) return;
  const body = JSON.stringify(payload);
  const signature = WEBHOOK_SECRET
    ? crypto.createHmac('sha256', WEBHOOK_SECRET).update(body).digest('hex')
    : '';
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Maarifazone-Signature': signature,
      },
      body,
    });
    console.log(`[worker] Webhook POST ${url} -> HTTP ${res.status}`);
  } catch (err) {
    console.error(`[worker] Webhook POST failed: ${err.message}`);
  }
}

async function probeVideo(filePath) {
  const { stdout } = await execFileAsync('ffprobe', [
    '-v', 'error',
    '-select_streams', 'v:0',
    '-show_entries', 'stream=width,height,r_frame_rate:format=duration',
    '-of', 'json',
    filePath,
  ]);
  const info = JSON.parse(stdout || '{}');
  const stream = (info.streams && info.streams[0]) || {};
  const duration = Math.round(parseFloat(info.format?.duration || '0')) || 0;
  const height = Number(stream.height || 720);
  const fpsRaw = String(stream.r_frame_rate || '24/1');
  const [num, den] = fpsRaw.split('/').map(Number);
  const fps = (num && den) ? Math.max(24, Math.min(60, Math.round(num / den))) : 24;
  return { duration, height, fps };
}

async function collectFiles(localDir, s3Prefix) {
  const files = [];
  const entries = await fsp.readdir(localDir, { withFileTypes: true });
  for (const entry of entries) {
    const full = path.join(localDir, entry.name);
    const key = `${s3Prefix.replace(/\/+$/, '')}/${entry.name}`;
    if (entry.isDirectory()) {
      files.push(...(await collectFiles(full, key)));
    } else if (entry.name.endsWith('.m3u8') || entry.name.endsWith('.ts')) {
      files.push({ full, key, name: entry.name });
    }
  }
  return files;
}

async function uploadDirectoryToS3(client, bucket, localDir, s3Prefix, isEdgeCdn = false) {
  const files = await collectFiles(localDir, s3Prefix);
  const concurrency = 6;
  for (let i = 0; i < files.length; i += concurrency) {
    const batch = files.slice(i, i + concurrency);
    await Promise.all(batch.map(async ({ full, key, name }) => {
      const isSegment = name.endsWith('.ts');
      const contentType = isSegment ? 'video/MP2T' : 'application/vnd.apple.mpegurl';
      const cacheControl = isSegment
        ? 'public, max-age=31536000, immutable'
        : (isEdgeCdn ? 'public, max-age=60' : 'private, max-age=60');
      const body = await fsp.readFile(full);
      await client.send(new PutObjectCommand({
        Bucket: bucket,
        Key: key,
        Body: body,
        ContentType: contentType,
        CacheControl: cacheControl,
      }));
    }));
  }
}

async function processTranscodeJob(job) {
  const {
    asset_uuid,
    raw_bucket = BUCKET_RAW,
    raw_key,
    hls_bucket = BUCKET_HLS,
    hls_prefix = `hls/${asset_uuid}`,
    r2_bucket = R2_BUCKET,
    webhook_url = DEFAULT_WEBHOOK_URL,
  } = job;

  const workDir = await fsp.mkdtemp(path.join(os.tmpdir(), `mz-hls-${asset_uuid}-`));
  const inputPath = path.join(workDir, 'source.mp4');
  const outDir = path.join(workDir, 'out');
  await fsp.mkdir(outDir, { recursive: true });

  try {
    console.log(`[worker] Starting low-latency HLS job for ${asset_uuid} (${raw_bucket}/${raw_key})`);
    const obj = await rustfsClient.send(new GetObjectCommand({ Bucket: raw_bucket, Key: raw_key }));
    await pipeline(obj.Body, fs.createWriteStream(inputPath));

    const { duration, height, fps } = await probeVideo(inputPath);
    const gopSize = Math.max(24, Math.round(fps * HLS_SEGMENT_SECONDS));

    // Build AES-128 key + keyinfo for FFmpeg encryption
    const keyBytes = crypto.randomBytes(16);
    const ivHex = crypto.randomBytes(16).toString('hex');
    const keyFilePath = path.join(workDir, 'enc.key');
    const keyInfoPath = path.join(workDir, 'enc.keyinfo');
    await fsp.writeFile(keyFilePath, keyBytes);
    // Placeholder key URI rewritten dynamically per scholar by Laravel MediaStreamController
    await fsp.writeFile(keyInfoPath, `KEY_URI_PLACEHOLDER\n${keyFilePath}\n${ivHex}\n`, 'utf8');

    // Broadcast-grade ABR ladder (360p -> 1080p Full HD, zero upscaling)
    const ladder = [
      { name: '360p', height: 360, profile: 'main', bitrate: '800k', maxrate: '900k', bufsize: '1600k', audio: '96k', bandwidth: 928000 },
      { name: '480p', height: 480, profile: 'main', bitrate: '1400k', maxrate: '1600k', bufsize: '2800k', audio: '128k', bandwidth: 1528000 },
      { name: '720p', height: 720, profile: 'high', bitrate: '2800k', maxrate: '3200k', bufsize: '5600k', audio: '128k', bandwidth: 2928000 },
      { name: '1080p', height: 1080, profile: 'high', bitrate: '5000k', maxrate: '5600k', bufsize: '10000k', audio: '192k', bandwidth: 5200000 },
    ].filter((r, idx) => idx === 0 || height >= r.height);

    const masterLines = ['#EXTM3U', '#EXT-X-VERSION:3', '#EXT-X-INDEPENDENT-SEGMENTS'];
    const builtResolutions = [];

    for (const rung of ladder) {
      const rungDir = path.join(outDir, rung.name);
      await fsp.mkdir(rungDir, { recursive: true });
      const variantPlaylist = path.join(rungDir, 'index.m3u8');
      const segPattern = path.join(rungDir, 'seg_%04d.ts');

      await execFileAsync('ffmpeg', [
        '-y',
        '-i', inputPath,
        '-vf', `scale=-2:${rung.height}:flags=lanczos`,
        '-c:v', 'libx264',
        '-preset', 'veryfast',
        '-tune', 'zerolatency',
        '-profile:v', rung.profile,
        '-pix_fmt', 'yuv420p',
        '-crf', '21',
        '-b:v', rung.bitrate,
        '-maxrate', rung.maxrate,
        '-bufsize', rung.bufsize,
        '-g', String(gopSize),
        '-keyint_min', String(gopSize),
        '-sc_threshold', '0',
        '-c:a', 'aac',
        '-b:a', rung.audio,
        '-ac', '2',
        '-ar', '48000',
        '-f', 'hls',
        '-hls_time', String(HLS_SEGMENT_SECONDS),
        '-hls_playlist_type', 'vod',
        '-hls_flags', 'independent_segments',
        '-hls_key_info_file', keyInfoPath,
        '-hls_segment_filename', segPattern,
        variantPlaylist,
      ], { maxBuffer: 20 * 1024 * 1024 });

      masterLines.push(`#EXT-X-STREAM-INF:BANDWIDTH=${rung.bandwidth},RESOLUTION=${Math.round((rung.height * 16) / 9)}x${rung.height},FRAME-RATE=${fps}.000`);
      masterLines.push(`${rung.name}/index.m3u8`);
      builtResolutions.push(rung.name);
    }

    await fsp.writeFile(path.join(outDir, 'master.m3u8'), masterLines.join('\n') + '\n', 'utf8');

    // Upload encrypted HLS tree to RustFS sovereign vault
    await uploadDirectoryToS3(rustfsClient, hls_bucket, outDir, hls_prefix, false);

    // Mirror encrypted HLS tree to Cloudflare R2 global edge if enabled
    let r2Synced = false;
    const effectiveR2Bucket = r2_bucket || R2_BUCKET;
    if (r2Client && effectiveR2Bucket) {
      await uploadDirectoryToS3(r2Client, effectiveR2Bucket, outDir, hls_prefix, true);
      r2Synced = true;
      console.log(`[worker] Mirrored ${asset_uuid} low-latency HLS (${HLS_SEGMENT_SECONDS}s) to Cloudflare R2 (${effectiveR2Bucket}/${hls_prefix})`);
    }

    await postWebhook(webhook_url, {
      asset_uuid,
      status: 'ready',
      hls_bucket,
      hls_manifest_path: `${hls_prefix.replace(/\/+$/, '')}/master.m3u8`,
      hls_key_hex: keyBytes.toString('hex'),
      hls_key_base64: keyBytes.toString('base64'),
      hls_key_iv: ivHex,
      duration_seconds: duration,
      resolutions: builtResolutions,
      r2_synced: r2Synced,
      r2_bucket: r2Synced ? effectiveR2Bucket : null,
      r2_path: r2Synced ? `${hls_prefix.replace(/\/+$/, '')}/master.m3u8` : null,
    });

    console.log(`[worker] Completed low-latency HLS transcode for ${asset_uuid} (${builtResolutions.join(', ')})`);
  } catch (err) {
    console.error(`[worker] Transcode failed for ${asset_uuid}:`, err);
    await postWebhook(webhook_url, {
      asset_uuid,
      status: 'failed',
      error_message: String(err.message || err).slice(0, 500),
    });
  } finally {
    await fsp.rm(workDir, { recursive: true, force: true }).catch(() => {});
  }
}

async function copySingleObjectToR2(sourceBucket, sourceKey, targetBucket, targetKey) {
  const obj = await rustfsClient.send(new GetObjectCommand({ Bucket: sourceBucket, Key: sourceKey }));
  const chunks = [];
  for await (const c of obj.Body) chunks.push(c);
  const body = Buffer.concat(chunks);
  const isSegment = sourceKey.endsWith('.ts');
  const isPlaylist = sourceKey.endsWith('.m3u8');
  const contentType = isSegment
    ? 'video/MP2T'
    : (isPlaylist ? 'application/vnd.apple.mpegurl' : (obj.ContentType || 'application/octet-stream'));
  const cacheControl = isSegment
    ? 'public, max-age=31536000, immutable'
    : 'public, max-age=300';

  await r2Client.send(new PutObjectCommand({
    Bucket: targetBucket,
    Key: targetKey || sourceKey,
    Body: body,
    ContentType: contentType,
    CacheControl: cacheControl,
  }));
}

async function syncToR2({ source_bucket = BUCKET_DOCS, source_key = '', prefix = '', target_bucket = R2_BUCKET, target_key = '' }) {
  if (!r2Client) {
    return { synced: false, reason: 'r2_disabled' };
  }
  const destBucket = target_bucket || R2_BUCKET;

  if (prefix) {
    const cleanPrefix = `${prefix.replace(/\/+$/, '')}/`;
    let token;
    const keys = [];
    do {
      const listed = await rustfsClient.send(new ListObjectsV2Command({
        Bucket: source_bucket,
        Prefix: cleanPrefix,
        ContinuationToken: token,
      }));
      for (const item of (listed.Contents || [])) {
        if (item.Key) keys.push(item.Key);
      }
      token = listed.IsTruncated ? listed.NextContinuationToken : undefined;
    } while (token);

    const concurrency = 6;
    for (let i = 0; i < keys.length; i += concurrency) {
      const batch = keys.slice(i, i + concurrency);
      await Promise.all(batch.map((k) => copySingleObjectToR2(source_bucket, k, destBucket, k)));
    }
    return { synced: true, bucket: destBucket, prefix: cleanPrefix, objects_copied: keys.length };
  }

  await copySingleObjectToR2(source_bucket, source_key, destBucket, target_key || source_key);
  return { synced: true, bucket: destBucket, key: target_key || source_key, objects_copied: 1 };
}

const server = http.createServer(async (req, res) => {
  try {
    if (req.method === 'GET' && req.url === '/health') {
      let rustfsOk = false;
      try {
        await rustfsClient.send(new HeadBucketCommand({ Bucket: BUCKET_RAW }));
        rustfsOk = true;
      } catch {
        rustfsOk = false;
      }
      let r2Connected = false;
      if (r2Client && R2_BUCKET) {
        try {
          await r2Client.send(new ListObjectsV2Command({ Bucket: R2_BUCKET, MaxKeys: 1 }));
          r2Connected = true;
        } catch {
          r2Connected = false;
        }
      }
      return jsonResponse(res, 200, {
        ok: true,
        service: 'maarifazone-ffmpeg-hls-worker',
        hls_segment_seconds: HLS_SEGMENT_SECONDS,
        max_resolution: '1080p',
        rustfs_connected: rustfsOk,
        r2_enabled: Boolean(r2Client),
        r2_connected: r2Connected,
        r2_bucket: r2Client ? R2_BUCKET : null,
      });
    }

    if (req.method === 'POST' && req.url === '/transcode') {
      if (!verifySecret(req)) return jsonResponse(res, 401, { error: 'Unauthorized' });
      const body = await readJsonBody(req);
      if (!body.asset_uuid || !body.raw_key) {
        return jsonResponse(res, 422, { error: 'asset_uuid and raw_key are required' });
      }
      setImmediate(() => processTranscodeJob(body));
      return jsonResponse(res, 202, { accepted: true, asset_uuid: body.asset_uuid });
    }

    if (req.method === 'POST' && req.url === '/sync-r2') {
      if (!verifySecret(req)) return jsonResponse(res, 401, { error: 'Unauthorized' });
      const body = await readJsonBody(req);
      if (!body.source_key && !body.prefix) {
        return jsonResponse(res, 422, { error: 'source_key or prefix is required' });
      }
      const result = await syncToR2(body);
      return jsonResponse(res, 200, result);
    }

    return jsonResponse(res, 404, { error: 'Not found' });
  } catch (err) {
    console.error('[worker] Request error:', err);
    return jsonResponse(res, 500, { error: err.message });
  }
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`[worker] Maarifazone FFmpeg Low-Latency HLS (${HLS_SEGMENT_SECONDS}s, up to 1080p) + R2 Worker listening on :${PORT} (R2: ${r2Client ? `ENABLED -> ${R2_BUCKET}` : 'disabled'})`);
});
