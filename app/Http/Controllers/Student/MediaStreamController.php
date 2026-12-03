<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\MediaVaultService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sovereign Media Streaming Controller
 *
 * Protects all adaptive HLS playlists (.m3u8), AES-128 decryption keys,
 * encrypted .ts segments, HTTP 206 byte-range videos, and private PDFs/slides
 * with strict Maarifazone enrollment & topic-payment verification.
 *
 * @package App\Http\Controllers\Student
 * @author Renatus Bernardo
 */
class MediaStreamController extends Controller
{
    public function __construct(private MediaVaultService $vault)
    {
    }

    /**
     * Serve rewritten master HLS playlist (master.m3u8).
     */
    public function playlist(Request $request, string $uuid): Response
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->authorizeMediaAccess($request, $asset);

        if (! $asset->isHlsReady()) {
            abort(404, 'Adaptive stream is not ready yet.');
        }

        $content = $this->vault->getRewrittenMasterPlaylist($asset);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Serve rewritten variant HLS playlist (360p / 480p / 720p).
     */
    public function variant(Request $request, string $uuid, string $quality): Response
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->authorizeMediaAccess($request, $asset);

        if (! $asset->isHlsReady()) {
            abort(404, 'Adaptive stream is not ready yet.');
        }

        $content = $this->vault->getRewrittenVariantPlaylist($asset, $quality);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Stream an encrypted .ts HLS segment (proxy fallback when Cloudflare R2 is not enabled).
     */
    public function segment(Request $request, string $uuid, string $quality, string $segment): StreamedResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->authorizeMediaAccess($request, $asset);

        return $this->vault->streamHlsSegment($asset, $quality, $segment);
    }

    /**
     * Serve the raw 16-byte binary AES-128 decryption key ONLY to authorized scholars.
     */
    public function key(Request $request, string $uuid): Response
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->authorizeMediaAccess($request, $asset);

        $rawKey = $this->vault->getRawDecryptionKey($asset);
        if ($rawKey === null) {
            abort(404, 'Decryption key unavailable.');
        }

        return response($rawKey, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => '16',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Stream raw MP4/WebM video with HTTP 206 byte-range support (fallback while transcoding or local mode).
     */
    public function stream(Request $request, string $uuid): StreamedResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->authorizeMediaAccess($request, $asset);

        return $this->vault->streamRawVideo($asset, $request);
    }

    /**
     * Stream private PDF (inline) or slide/material file (inline or download).
     */
    public function document(Request $request, string $uuid): StreamedResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        $this->authorizeMediaAccess($request, $asset);

        $forceDownload = $request->boolean('download', false);
        return $this->vault->streamDocument($asset, $forceDownload);
    }

    /**
     * Verify whether the current user (web session or Sanctum API) can access this MediaAsset.
     */
    protected function authorizeMediaAccess(Request $request, MediaAsset $asset): void
    {
        // Course intro preview videos are publicly playable on the catalog page
        if ($asset->kind === MediaAsset::KIND_INTRO_VIDEO) {
            return;
        }

        $user = $request->user() ?? Auth::user();

        // Find linked lesson (direct relation or lookup)
        $lesson = $asset->lesson_id
            ? Lesson::with('topic.course')->find($asset->lesson_id)
            : Lesson::with('topic.course')
                ->where('video_media_asset_id', $asset->id)
                ->orWhere('attachment_media_asset_id', $asset->id)
                ->first();

        // Free / preview lessons are accessible
        if ($lesson) {
            if ($lesson->is_preview || $lesson->is_free) {
                return;
            }
            if ($lesson->topic && ($lesson->topic->is_free || (float) $lesson->topic->price <= 0)) {
                return;
            }
        }

        if (! $user instanceof User) {
            abort(403, 'Authentication required to access protected course media.');
        }

        // Admins and the course's assigned instructors can always inspect & preview
        if ($user->isAdmin() || $user->role === 'admin') {
            return;
        }

        if ((int) $asset->uploaded_by === (int) $user->id) {
            return;
        }

        $course = $lesson?->topic?->course ?? ($asset->course_id ? Course::find($asset->course_id) : null);

        if ($course && $course->canUserManageCurriculum($user)) {
            return;
        }

        if (! $course) {
            abort(403, 'You do not have access to this media asset.');
        }

        // Free course is open to authenticated scholars
        if ($course->pricing_model === 'free') {
            return;
        }

        // Check active full-course OR topic-specific enrollment
        $enrollments = Enrollment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', [Enrollment::STATUS_APPROVED, Enrollment::STATUS_COMPLETED])
            ->get();

        if ($enrollments->isEmpty()) {
            abort(403, 'Enroll in this course or unlock this topic to access this media.');
        }

        // Full course enrollment (course_topic_id is null) unlocks everything
        if ($enrollments->contains(fn ($e) => empty($e->course_topic_id))) {
            return;
        }

        // Topic-specific enrollment unlocks lessons belonging to that topic
        if ($lesson && $lesson->course_topic_id) {
            if ($enrollments->contains(fn ($e) => (int) $e->course_topic_id === (int) $lesson->course_topic_id)) {
                return;
            }
        }

        abort(403, 'Please unlock this topic or enroll in the full course to access this media.');
    }
}

