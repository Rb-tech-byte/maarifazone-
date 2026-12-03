import {
  S3Client,
  HeadBucketCommand,
  CreateBucketCommand,
} from '@aws-sdk/client-s3';

const endpoint = process.env.RUSTFS_ENDPOINT || 'http://rustfs:9000';
const accessKeyId = process.env.RUSTFS_ACCESS_KEY || 'maarifazone_vault';
const secretAccessKey = process.env.RUSTFS_SECRET_KEY || 'MzVault2026SecureKey!';
const region = process.env.RUSTFS_REGION || 'us-east-1';

const buckets = [
  process.env.BUCKET_RAW || 'maarifazone-raw',
  process.env.BUCKET_HLS || 'maarifazone-hls',
  process.env.BUCKET_DOCS || 'maarifazone-docs',
];

const s3 = new S3Client({
  region,
  endpoint,
  forcePathStyle: true,
  credentials: { accessKeyId, secretAccessKey },
});

async function waitForRustFS(maxAttempts = 30) {
  for (let i = 1; i <= maxAttempts; i++) {
    try {
      const res = await fetch(endpoint, { method: 'GET' });
      if (res.status > 0) {
        console.log(`[bootstrap] RustFS reachable at ${endpoint} (HTTP ${res.status})`);
        return;
      }
    } catch {
      // retry
    }
    console.log(`[bootstrap] Waiting for RustFS (${i}/${maxAttempts})...`);
    await new Promise((r) => setTimeout(r, 1500));
  }
  throw new Error(`RustFS did not become ready at ${endpoint}`);
}

async function ensureBucket(bucket) {
  try {
    await s3.send(new HeadBucketCommand({ Bucket: bucket }));
    console.log(`[bootstrap] Bucket exists: ${bucket}`);
  } catch {
    await s3.send(new CreateBucketCommand({ Bucket: bucket }));
    console.log(`[bootstrap] Created private bucket: ${bucket}`);
  }
}

async function main() {
  await waitForRustFS();
  for (const bucket of buckets) {
    await ensureBucket(bucket);
  }
  console.log('[bootstrap] All Maarifazone RustFS buckets ready.');
}

main().catch((err) => {
  console.error('[bootstrap] Fatal error:', err);
  process.exit(1);
});

