<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MediaVaultService;
use App\Services\SettingsRepository;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin Sovereign Media Storage Settings Controller
 *
 * Super-Admin-only infrastructure control panel for RustFS primary storage,
 * FFmpeg AES-128 HLS Transcoder Worker, RustFS MCP Server, and Cloudflare R2 edge mirroring.
 * Regular instructors and the Course Builder never see these internals.
 *
 * @package App\Http\Controllers\Admin
 * @author Renatus Bernardo
 */
class MediaSettingsController extends Controller
{
    public function __construct(
        private SettingsRepository $settings,
        private MediaVaultService $vault
    ) {
    }

    public function index(): View
    {
        $config = $this->vault->getRuntimeConfig();
        $health = $this->vault->checkHealth();

        return view('admin.settings.media', compact('config', 'health'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'media_storage_driver' => 'required|in:auto,rustfs,rustfs_r2,local',
            'rustfs_endpoint' => 'nullable|url|max:255',
            'rustfs_public_endpoint' => 'nullable|url|max:255',
            'rustfs_console_url' => 'nullable|url|max:255',
            'rustfs_mcp_url' => 'nullable|url|max:255',
            'rustfs_region' => 'nullable|string|max:50',
            'rustfs_access_key' => 'nullable|string|max:255',
            'rustfs_secret_key' => 'nullable|string|max:255',
            'rustfs_bucket_raw' => 'nullable|string|max:100',
            'rustfs_bucket_hls' => 'nullable|string|max:100',
            'rustfs_bucket_docs' => 'nullable|string|max:100',

            'media_worker_enabled' => 'nullable|boolean',
            'media_worker_url' => 'nullable|url|max:255',
            'media_worker_token' => 'nullable|string|max:255',
            'media_webhook_secret' => 'nullable|string|max:255',
            'media_webhook_url' => 'nullable|url|max:255',

            'r2_enabled' => 'nullable|boolean',
            'r2_account_id' => 'nullable|string|max:100',
            'r2_endpoint' => 'nullable|url|max:255',
            'r2_public_domain' => 'nullable|url|max:255',
            'r2_access_key' => 'nullable|string|max:255',
            'r2_secret_key' => 'nullable|string|max:255',
            'r2_bucket_hls' => 'nullable|string|max:100',
            'r2_bucket_docs' => 'nullable|string|max:100',
            'r2_catalog_uri' => 'nullable|url|max:255',
            'r2_warehouse' => 'nullable|string|max:120',
        ]);

        $payload = [
            'media_storage_driver' => ['value' => $validated['media_storage_driver'], 'type' => 'string'],
            'rustfs_endpoint' => ['value' => rtrim((string) ($validated['rustfs_endpoint'] ?? ''), '/'), 'type' => 'string'],
            'rustfs_public_endpoint' => ['value' => rtrim((string) ($validated['rustfs_public_endpoint'] ?? ''), '/'), 'type' => 'string'],
            'rustfs_console_url' => ['value' => rtrim((string) ($validated['rustfs_console_url'] ?? ''), '/'), 'type' => 'string'],
            'rustfs_mcp_url' => ['value' => rtrim((string) ($validated['rustfs_mcp_url'] ?? ''), '/'), 'type' => 'string'],
            'rustfs_region' => ['value' => $validated['rustfs_region'] ?? 'us-east-1', 'type' => 'string'],
            'rustfs_access_key' => ['value' => $validated['rustfs_access_key'] ?? '', 'type' => 'string'],
            'rustfs_bucket_raw' => ['value' => $validated['rustfs_bucket_raw'] ?? 'maarifazone-raw', 'type' => 'string'],
            'rustfs_bucket_hls' => ['value' => $validated['rustfs_bucket_hls'] ?? 'maarifazone-hls', 'type' => 'string'],
            'rustfs_bucket_docs' => ['value' => $validated['rustfs_bucket_docs'] ?? 'maarifazone-docs', 'type' => 'string'],

            'media_worker_enabled' => ['value' => $request->boolean('media_worker_enabled'), 'type' => 'boolean'],
            'media_worker_url' => ['value' => rtrim((string) ($validated['media_worker_url'] ?? ''), '/'), 'type' => 'string'],
            'media_webhook_url' => ['value' => $validated['media_webhook_url'] ?? '', 'type' => 'string'],

            'r2_enabled' => ['value' => $request->boolean('r2_enabled'), 'type' => 'boolean'],
            'r2_account_id' => ['value' => $validated['r2_account_id'] ?? '', 'type' => 'string'],
            'r2_endpoint' => ['value' => rtrim((string) ($validated['r2_endpoint'] ?? ''), '/'), 'type' => 'string'],
            'r2_public_domain' => ['value' => rtrim((string) ($validated['r2_public_domain'] ?? ''), '/'), 'type' => 'string'],
            'r2_access_key' => ['value' => $validated['r2_access_key'] ?? '', 'type' => 'string'],
            'r2_bucket_hls' => ['value' => $validated['r2_bucket_hls'] ?? 'maarifa23', 'type' => 'string'],
            'r2_bucket_docs' => ['value' => ($validated['r2_bucket_docs'] ?? '') ?: ($validated['r2_bucket_hls'] ?? 'maarifa23'), 'type' => 'string'],
            'r2_catalog_uri' => ['value' => rtrim((string) ($validated['r2_catalog_uri'] ?? ''), '/'), 'type' => 'string'],
            'r2_warehouse' => ['value' => $validated['r2_warehouse'] ?? '', 'type' => 'string'],
        ];

        // Only overwrite encrypted secrets when a new non-empty secret is entered
        foreach (['rustfs_secret_key', 'media_worker_token', 'media_webhook_secret', 'r2_secret_key'] as $secretKey) {
            if (! empty($validated[$secretKey])) {
                $payload[$secretKey] = ['value' => $validated[$secretKey], 'type' => 'string', 'encrypted' => true];
            }
        }

        $this->settings->updateGroup('media_vault', $payload);

        ToastMagic::success('Sovereign Media Storage configuration saved successfully.');

        return redirect()->route('admin.settings.media');
    }

    public function testConnection(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'health' => $this->vault->checkHealth(),
        ]);
    }

    public function syncR2(): RedirectResponse
    {
        $result = $this->vault->syncPendingToR2();
        if (($result['synced'] ?? 0) > 0) {
            ToastMagic::success($result['message']);
        } else {
            ToastMagic::info($result['message']);
        }

        return redirect()->route('admin.settings.media');
    }
}

