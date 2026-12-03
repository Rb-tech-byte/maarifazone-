<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Services\MediaVaultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sovereign Media Transcode Webhook Controller
 *
 * Receives HMAC-SHA256 signed callbacks from the self-hosted FFmpeg HLS worker
 * once multi-bitrate AES-128 transcoding (and optional Cloudflare R2 sync) completes.
 *
 * @package App\Http\Controllers\Api
 * @author Renatus Bernardo
 */
class MediaWebhookController extends Controller
{
    public function __construct(private MediaVaultService $vault)
    {
    }

    /**
     * Handle POST /api/media/webhook/transcode-complete
     */
    public function transcodeComplete(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Maarifazone-Signature');

        if (! $this->vault->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        $validated = $request->validate([
            'asset_uuid' => 'required|string|max:64',
            'status' => 'required|in:ready,failed',
            'hls_bucket' => 'nullable|string|max:100',
            'hls_manifest_path' => 'nullable|string|max:500',
            'hls_key_hex' => 'nullable|string|size:32',
            'hls_key_base64' => 'nullable|string|max:64',
            'hls_key_iv' => 'nullable|string|max:64',
            'duration_seconds' => 'nullable|integer|min:0',
            'resolutions' => 'nullable|array',
            'resolutions.*' => 'string|max:24',
            'r2_synced' => 'nullable|boolean',
            'r2_bucket' => 'nullable|string|max:100',
            'r2_path' => 'nullable|string|max:500',
            'error_message' => 'nullable|string|max:2000',
        ]);

        $asset = MediaAsset::where('uuid', $validated['asset_uuid'])->first();
        if (! $asset) {
            return response()->json(['error' => 'Media asset not found.'], 404);
        }

        if ($validated['status'] === 'failed') {
            $asset->update([
                'status' => MediaAsset::STATUS_FAILED,
                'error_message' => $validated['error_message'] ?? 'Transcoding failed.',
            ]);

            return response()->json(['received' => true, 'status' => 'failed']);
        }

        $update = [
            'status' => MediaAsset::STATUS_READY,
            'hls_bucket' => $validated['hls_bucket'] ?? $asset->hls_bucket,
            'hls_manifest_path' => $validated['hls_manifest_path'] ?? $asset->hls_manifest_path,
            'hls_key_iv' => $validated['hls_key_iv'] ?? $asset->hls_key_iv,
            'duration_seconds' => $validated['duration_seconds'] ?? $asset->duration_seconds,
            'resolutions' => $validated['resolutions'] ?? $asset->resolutions,
            'r2_synced' => (bool) ($validated['r2_synced'] ?? false),
            'r2_bucket' => $validated['r2_bucket'] ?? null,
            'r2_path' => $validated['r2_path'] ?? null,
            'r2_synced_at' => ! empty($validated['r2_synced']) ? now() : null,
            'error_message' => null,
        ];

        if (! empty($validated['hls_key_hex'])) {
            $update['hls_key_encrypted'] = $validated['hls_key_hex'];
        } elseif (! empty($validated['hls_key_base64'])) {
            $decodedKey = base64_decode($validated['hls_key_base64'], true);
            if ($decodedKey !== false && strlen($decodedKey) === 16) {
                $update['hls_key_encrypted'] = bin2hex($decodedKey);
            }
        }

        $asset->update($update);

        // Auto-populate lesson duration (in minutes) if not yet manually set
        if (! empty($validated['duration_seconds']) && $validated['duration_seconds'] > 0) {
            $durationMinutes = (int) max(1, round($validated['duration_seconds'] / 60));
            Lesson::where('video_media_asset_id', $asset->id)
                ->where(function ($q) {
                    $q->whereNull('duration')->orWhere('duration', 0);
                })
                ->update(['duration' => $durationMinutes]);
        }

        return response()->json([
            'received' => true,
            'asset_uuid' => $asset->uuid,
            'status' => $asset->status,
        ]);
    }
}
