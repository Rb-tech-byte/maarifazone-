<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\MediaAsset;
use App\Services\MediaVaultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Sovereign Media Upload Controller
 *
 * Handles seamless chunked uploads for videos, PDFs, slides, and downloadable
 * learning materials inside the Course Builder. Storage infrastructure details
 * (RustFS, Cloudflare R2, local vault) are completely abstracted away.
 *
 * @package App\Http\Controllers\Admin
 * @author Renatus Bernardo
 */
class MediaUploadController extends Controller
{
    public function __construct(private MediaVaultService $vault)
    {
    }

    /**
     * Lightweight authenticated session keepalive & CSRF refresh for Course Builder.
     */
    public function keepalive(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'csrf' => csrf_token(),
        ]);
    }

    /**
     * Step 1: Initialize a chunked upload session.
     */
    public function init(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kind' => 'required|in:video,intro_video,pdf,ppt,document,material',
            'filename' => 'required|string|max:255',
            'mime_type' => 'nullable|string|max:120',
            'size_bytes' => 'required|integer|min:1',
            'total_chunks' => 'nullable|integer|min:1|max:4000',
            'course_id' => 'nullable|integer|exists:courses,id',
            'lesson_id' => 'nullable|integer|exists:lessons,id',
        ]);

        $user = Auth::user();
        if (! $this->canUploadForCourse($user, $validated['course_id'] ?? null)) {
            return response()->json(['message' => 'You are not authorized to upload media for this course.'], 403);
        }

        try {
            $asset = $this->vault->initUpload($user, $validated);
            return response()->json([
                'success' => true,
                'asset' => $asset->toBuilderSummary(),
                'chunk_size_bytes' => (int) config('media.chunk_size_bytes', 1536 * 1024),
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Could not start media upload: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Step 2: Receive an individual file chunk.
     */
    public function chunk(Request $request): JsonResponse
    {
        @set_time_limit(0);

        $validated = $request->validate([
            'uuid' => 'required|string|max:64',
            'chunk_index' => 'required|integer|min:0',
            'chunk' => 'required|file',
        ]);

        $asset = MediaAsset::where('uuid', $validated['uuid'])->first();
        if (! $asset) {
            return response()->json(['success' => false, 'message' => 'Upload session not found. Please start the upload again.'], 404);
        }
        $user = Auth::user();

        if (! $this->canManageAsset($user, $asset)) {
            return response()->json(['message' => 'Unauthorized upload session.'], 403);
        }

        try {
            $result = $this->vault->storeChunk($asset, (int) $validated['chunk_index'], $request->file('chunk'));
            return response()->json([
                'success' => true,
                'chunk' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Failed to save chunk: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Step 3: Assemble chunks, store in vault, and trigger background optimization.
     */
    public function complete(Request $request): JsonResponse
    {
        @set_time_limit(0);

        $validated = $request->validate([
            'uuid' => 'required|string|max:64',
            'total_chunks' => 'required|integer|min:1|max:4000',
        ]);

        $asset = MediaAsset::where('uuid', $validated['uuid'])->first();
        if (! $asset) {
            return response()->json(['success' => false, 'message' => 'Upload session not found. Please start the upload again.'], 404);
        }
        $user = Auth::user();

        if (! $this->canManageAsset($user, $asset)) {
            return response()->json(['message' => 'Unauthorized upload session.'], 403);
        }

        try {
            $completed = $this->vault->completeUpload($asset, (int) $validated['total_chunks']);
            return response()->json([
                'success' => true,
                'asset' => $completed->toBuilderSummary(),
            ]);
        } catch (Throwable $e) {
            $asset->update([
                'status' => MediaAsset::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Poll processing/optimization status (storage-agnostic).
     */
    public function status(string $uuid): JsonResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->first();
        if (! $asset) {
            return response()->json(['success' => false, 'message' => 'Media asset not found.'], 404);
        }
        $user = Auth::user();

        if (! $this->canManageAsset($user, $asset)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        return response()->json([
            'success' => true,
            'asset' => $asset->toBuilderSummary(),
        ]);
    }

    /**
     * Delete an uploaded media asset cleanly.
     */
    public function destroy(string $uuid): JsonResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->first();
        if (! $asset) {
            return response()->json(['success' => false, 'message' => 'Media asset not found.'], 404);
        }
        $user = Auth::user();

        if (! $this->canManageAsset($user, $asset)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $this->vault->deleteAsset($asset);

        return response()->json([
            'success' => true,
            'message' => 'Media removed.',
        ]);
    }

    protected function canUploadForCourse($user, ?int $courseId): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() || $user->role === 'admin') {
            return true;
        }
        if ($courseId) {
            $course = Course::find($courseId);
            return $course ? $course->canUserManageCurriculum($user) : false;
        }
        return $user->role === 'instructor';
    }

    protected function canManageAsset($user, MediaAsset $asset): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin() || $user->role === 'admin') {
            return true;
        }
        if ((int) $asset->uploaded_by === (int) $user->id) {
            return true;
        }
        if ($asset->course_id) {
            $course = Course::find($asset->course_id);
            return $course ? $course->canUserManageCurriculum($user) : false;
        }
        return false;
    }
}

