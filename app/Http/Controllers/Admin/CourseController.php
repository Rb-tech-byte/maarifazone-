<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\Enrollment;
use App\Models\Review;
use App\Models\Payment;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Course Controller
 *
 * This controller handles the management of courses.
 *
 * @package App\Http\Controllers\Admin
 * @author Renatus Bernardo
 */
class CourseController extends Controller
{
    /**
     * Display all courses
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $perPage = (int) request()->input('per_page', 4);
        if ($perPage < 1 || $perPage > 100) {
            $perPage = 4;
        }

        $query = Course::with(['instructor', 'courseCategory', 'introMediaAsset'])
            ->withCount(['enrollments', 'topics', 'lessons', 'mediaAssets']);

        if (request()->has('search') && request()->search) {
            $search = trim(request()->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhereHas('instructor', function ($iq) use ($search) {
                        $iq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if (request()->has('status') && request()->status) {
            if (request()->status === 'archived') {
                $query->where('status', 'archived');
            } else {
                $query->where('status', request()->status);
            }
        } else {
            $query->where('status', '!=', 'archived');
        }

        if (request()->has('category') && request()->category) {
            $query->where('category', request()->category);
        }

        if (request()->has('visibility') && request()->visibility) {
            $query->where('visibility', request()->visibility);
        }

        if (request()->has('pricing_model') && request()->pricing_model) {
            $query->where('pricing_model', request()->pricing_model);
        }

        $courses = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $stats = [
            'total'             => Course::where('status', '!=', 'archived')->count(),
            'published'         => Course::where('status', 'published')->count(),
            'pending'           => Course::where('status', 'pending')->count(),
            'draft'             => Course::where('status', 'draft')->count(),
            'archived'          => Course::where('status', 'archived')->count(),
            'total_enrollments' => Enrollment::count(),
        ];
        $pendingCount = $stats['pending'];

        $categories = Course::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'html'       => view('admin.courses.partials.courses-list', compact('courses'))->render(),
                'pagination' => (string) $courses->links('vendor.pagination.stisla-default'),
                'total'      => $courses->total(),
                'firstItem'  => $courses->firstItem() ?? 0,
                'lastItem'   => $courses->lastItem() ?? 0,
                'stats'      => $stats,
            ]);
        }

        return view('admin.courses.index', compact('courses', 'pendingCount', 'stats', 'categories', 'perPage'));
    }

    /**
     * Display pending courses for approval
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function pending()
    {
        $courses = Course::where('status', 'pending')
            ->with('instructor')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.courses.pending', compact('courses'));
    }

    /**
     * Approve a course
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function approve($id)
    {
        $course = Course::findOrFail($id);

        $request = request();
        $reason = $request->input('reason', '');

        $course->status = 'published';
        $course->visibility = 'public';
        $course->approval_reason = $reason;
        $course->rejection_reason = null;
        $course->save();

        $message = "Course '{$course->title}' has been approved and published successfully.";
        if ($reason) {
            $message .= " Reason: {$reason}";
        }

        ToastMagic::success($message);
        return back();
    }

    /**
     * Reject a course
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reject($id)
    {
        $course = Course::findOrFail($id);

        $request = request();
        $reason = $request->input('reason', '');

        $courseTitle = $course->title;
        $course->status = 'draft';
        $course->rejection_reason = $reason;
        $course->approval_reason = null;
        $course->save();

        $message = "Course '{$courseTitle}' has been rejected and set back to draft.";
        if ($reason) {
            $message .= " Reason: {$reason}";
        }

        ToastMagic::info($message);
        return back();
    }

    /**
     * Display course details
     *
     * @param int $id
     * @return \Illuminate\Contracts\View\View
     */
    public function show($id)
    {
        $course = Course::with([
            'instructor',
            'introMediaAsset',
            'topics.lessons.videoMediaAsset',
            'topics.lessons.attachmentMediaAsset',
            'enrollments',
            'reviews.user',
            'reviews.replies.user'
        ])->withCount('mediaAssets')->findOrFail($id);

        $lessonCount = $course->topics->sum(function ($topic) {
            return $topic->lessons->count();
        });

        $totalDuration = $course->topics->sum(function ($topic) {
            return $topic->lessons->sum(function ($lesson) {
                return $lesson->duration ?? 0;
            });
        });

        $reviews = $course->reviews;
        $totalReviews = $reviews->count();
        $averageRating = $totalReviews > 0 ? round($reviews->avg('rating'), 1) : 0;

        return view('admin.courses.show', compact(
            'course',
            'lessonCount',
            'totalDuration',
            'totalReviews',
            'averageRating'
        ));
    }

    /**
     * Update course status
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateStatus($id)
    {
        $course = Course::findOrFail($id);
        $request = request();

        $newStatus = $request->input('status');
        $oldStatus = $course->status;

        $validStatuses = ['draft', 'pending', 'published', 'archived'];
        if (!in_array($newStatus, $validStatuses)) {
            ToastMagic::error('Invalid status selected.');
            return back();
        }

        $course->status = $newStatus;
        if ($newStatus === 'published') {
            $course->visibility = 'public';
        }

        if ($newStatus === 'archived') {
            $course->deleted_date = now();
        } else {
            $course->deleted_date = null;
        }

        if ($newStatus !== 'published' && $oldStatus === 'pending') {
            $course->approval_reason = null;
        }
        if ($newStatus !== 'draft' && $oldStatus === 'pending') {
            $course->rejection_reason = null;
        }

        $course->save();

        $statusLabels = [
            'draft' => 'Draft',
            'pending' => 'Pending',
            'published' => 'Published',
            'archived' => 'Archived'
        ];

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Course '{$course->title}' status has been changed to {$statusLabels[$newStatus]}.",
                'status'  => $newStatus,
            ]);
        }

        ToastMagic::success("Course '{$course->title}' status has been changed to {$statusLabels[$newStatus]}.");
        return back();
    }

    /**
     * Archive a course (soft delete)
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $course = Course::findOrFail($id);
        $courseTitle = $course->title;

        $course->status = 'archived';
        $course->deleted_date = now();
        $course->save();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Course '{$courseTitle}' has been archived successfully.",
            ]);
        }

        ToastMagic::success("Course '{$courseTitle}' has been archived successfully.");
        return back();
    }
    /**
     * Permanently delete a course and all related data (3-step confirmation)
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function fullDelete($id)
    {
        $course = Course::with(['topics.lessons', 'enrollments.payment', 'reviews'])->findOrFail($id);
        $courseTitle = $course->title;

        try {
            DB::beginTransaction();

            // 1. Delete associated media files for the course
            if ($course->featured_image) {
                Storage::disk('public')->delete($course->featured_image);
            }
            if ($course->intro_video) {
                Storage::disk('public')->delete($course->intro_video);
            }

            // 2. Cascade delete topics and lessons
            foreach ($course->topics as $topic) {
                foreach ($topic->lessons as $lesson) {
                    if ($lesson->video_path) {
                        Storage::disk('public')->delete($lesson->video_path);
                    }
                    $lesson->progress()->delete();
                    $lesson->delete();
                }

                $topic->delete();
            }

            // 3. Delete enrollments and their related data
            foreach ($course->enrollments as $enrollment) {
                if ($enrollment->payment && !$enrollment->payment->bundle_id) {
                    if ($enrollment->payment->receipt_file) {
                        Storage::disk('public')->delete($enrollment->payment->receipt_file);
                    }
                    $enrollment->payment->delete();
                }
                
                $enrollment->lessonProgress()->delete();
                $enrollment->delete();
            }

            // 4. Delete reviews and replies
            foreach ($course->reviews as $review) {
                $review->replies()->delete();
                $review->delete();
            }

            // 5. Remove from bundles
            DB::table('bundle_courses')->where('course_id', $course->id)->delete();

            // 6. Finally delete the course record
            $course->delete();

            DB::commit();

            ToastMagic::success("Course '{$courseTitle}' and all its related data have been permanently deleted.");
            return redirect()->route('admin.courses.index');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Course Deletion Error: " . $e->getMessage());
            ToastMagic::error("An error occurred while deleting the course: " . $e->getMessage());
            return back();
        }
    }
}

