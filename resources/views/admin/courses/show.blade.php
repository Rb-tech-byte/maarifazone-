@extends('layouts.admin')

@section('title', 'Course Details')
@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.courses.index') }}">Courses</a></div>
        <div class="breadcrumb-item">{{ \Illuminate\Support\Str::limit($course->title, 36) }}</div>
    </div>
@endsection

@push('styles')
    <style>
        .mz-cd-card { border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04); overflow: hidden; }
        .mz-cd-header { background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
        .mz-cd-title { font-size: 1.15rem; font-weight: 700; color: #0f172a; margin: 0; line-height: 1.3; }
        .mz-cd-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .mz-cd-hero { display: flex; flex-wrap: wrap; gap: 16px; align-items: stretch; padding: 14px 18px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .mz-cd-thumb { width: 210px; height: 120px; border-radius: 8px; overflow: hidden; flex-shrink: 0; background: #0f172a; display: flex; align-items: center; justify-content: center; border: 1px solid #e2e8f0; }
        .mz-cd-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .mz-cd-metrics { flex: 1 1 320px; display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; align-content: center; }
        .mz-cd-stat { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 11px; }
        .mz-cd-stat-label { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.4px; color: #64748b; font-weight: 700; margin-bottom: 2px; }
        .mz-cd-stat-val { font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.35; }
        .mz-cd-tabs { padding: 0 18px; background: #ffffff; border-bottom: 1px solid #e2e8f0; }
        .mz-cd-tabs .nav-link { padding: 10px 14px; font-size: 13px; font-weight: 600; color: #475569; border: 0; border-bottom: 2px solid transparent; }
        .mz-cd-tabs .nav-link.active { color: #0f172a; border-bottom-color: #2563eb; background: transparent; }
        .mz-cd-body { padding: 16px 18px; }
        .mz-cd-desc-box { font-size: 13.5px; line-height: 1.6; color: #334155; }
        .mz-cd-desc-box h2, .mz-cd-desc-box h3 { font-size: 15px; font-weight: 700; color: #0f172a; margin-top: 12px; margin-bottom: 6px; }
        .mz-cd-meta-panel { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; font-size: 12.5px; }
        .mz-cd-topic { border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px; overflow: hidden; background: #ffffff; }
        .mz-cd-topic-btn { width: 100%; text-align: left; background: #f8fafc; border: 0; padding: 9px 12px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; font-size: 13px; font-weight: 600; color: #0f172a; cursor: pointer; }
        .mz-cd-topic-btn:hover { background: #f1f5f9; }
        .mz-cd-topic-btn .mz-chevron { transition: transform 0.15s ease; color: #64748b; }
        .mz-cd-topic-btn[aria-expanded="true"] .mz-chevron { transform: rotate(90deg); color: #0f172a; }
        .mz-cd-lesson-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 12px; border-top: 1px solid #f1f5f9; font-size: 12.5px; }
        @media (max-width: 576px) { .mz-cd-thumb { width: 100%; height: 150px; } }
    </style>
@endpush

@section('main-content')
    @php
        $statusClasses = [
            'published' => 'bg-success text-white',
            'pending' => 'bg-warning text-dark',
            'draft' => 'bg-secondary text-white',
            'archived' => 'bg-dark text-white',
        ];
        $currentStatusClass = $statusClasses[$course->status] ?? 'bg-secondary text-white';
        $fullAccessCount = $course->enrollments->whereNull('course_topic_id')->count();
        $topicAccessCount = $course->enrollments->whereNotNull('course_topic_id')->count();
        $paidTopicsCount = $course->topics->filter(fn ($t) => ! $t->is_free && (float) $t->price > 0)->count();
    @endphp

    <div class="card mz-cd-card mb-0">
        <!-- Compact Native Header -->
        <div class="mz-cd-header">
            <div style="min-width: 220px; flex: 1;">
                <h4 class="mz-cd-title">{{ $course->title }}</h4>
                <div class="mt-1 d-flex flex-wrap align-items-center" style="gap: 6px;">
                    @if ($course->category)
                        <span class="badge badge-info">{{ $course->category }}</span>
                    @endif
                    @if ($course->difficulty)
                        <span class="badge badge-light border text-dark">{{ ucfirst($course->difficulty) }}</span>
                    @endif
                    @if ($course->language)
                        <span class="badge badge-light border text-muted"><i class="fas fa-globe mr-1"></i>{{ $course->language }}</span>
                    @endif
                    <span class="badge badge-light border text-muted">{{ ucfirst($course->visibility ?? 'public') }}</span>
                </div>
            </div>

            <div class="mz-cd-toolbar">
                <form action="{{ route('admin.courses.update-status', $course->id) }}" method="POST" class="d-inline-block mb-0">
                    @csrf
                    <select name="status"
                        class="form-control form-control-sm status-select {{ $currentStatusClass }}"
                        style="min-width: 112px; height: 31px; font-weight: 600; border: 0;"
                        data-course-id="{{ $course->id }}"
                        data-current-status="{{ $course->status }}"
                        onchange="updateStatusColor(this); this.form.submit();">
                        <option value="draft" {{ $course->status === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="pending" {{ $course->status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="published" {{ $course->status === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="archived" {{ $course->status === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </form>

                @if ($course->status === 'pending')
                    <button type="button" class="btn btn-sm btn-success approve-course-btn"
                        data-course-id="{{ $course->id }}" data-course-title="{{ $course->title }}">
                        <i class="fas fa-check mr-1"></i>Approve
                    </button>
                    <button type="button" class="btn btn-sm btn-warning reject-course-btn"
                        data-course-id="{{ $course->id }}" data-course-title="{{ $course->title }}">
                        <i class="fas fa-times mr-1"></i>Reject
                    </button>
                @endif

                <a href="{{ route('admin.courses.edit', $course->id) }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-edit mr-1"></i>Edit
                </a>

                @if ($course->status !== 'archived')
                    <form action="{{ route('admin.courses.destroy', $course->id) }}" method="POST" class="d-inline mb-0"
                        onsubmit="return confirm('Archive this course?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Archive course">
                            <i class="fas fa-archive"></i>
                        </button>
                    </form>
                @endif

                <a href="{{ route('admin.courses.index') }}" class="btn btn-sm btn-light border" title="Back to courses">
                    <i class="fas fa-arrow-left mr-1"></i>Back
                </a>
            </div>
        </div>

        <!-- Compact Above-the-Fold Summary Strip -->
        <div class="mz-cd-hero">
            <div class="mz-cd-thumb">
                @if ($course->featured_image)
                    <img src="{{ asset('storage/' . $course->featured_image) }}" alt="{{ $course->title }}">
                @else
                    <i class="fas fa-book fa-2x text-white-50"></i>
                @endif
            </div>

            <div class="mz-cd-metrics">
                <div class="mz-cd-stat">
                    <div class="mz-cd-stat-label">Pricing</div>
                    <div class="mz-cd-stat-val">
                        @if ($course->pricing_model === 'free')
                            <span class="text-success">Free</span>
                        @else
                            {{ $course->formatPrice($course->sale_price ?: ($course->regular_price ?? 0)) }}
                            @if ($course->sale_price && $course->regular_price)
                                <small class="text-muted" style="text-decoration: line-through;">{{ $course->formatPrice($course->regular_price) }}</small>
                            @endif
                        @endif
                    </div>
                    <div class="text-muted" style="font-size: 11px;">
                        {{ $paidTopicsCount }}/{{ $course->topics->count() }} paid topics
                    </div>
                </div>

                <div class="mz-cd-stat">
                    <div class="mz-cd-stat-label">Instructor</div>
                    <div class="mz-cd-stat-val text-truncate">
                        {{ $course->instructor->name ?? 'Unassigned' }}
                    </div>
                    <div class="text-muted text-truncate" style="font-size: 11px;">
                        {{ $course->instructor->email ?? '—' }}
                    </div>
                </div>

                <div class="mz-cd-stat">
                    <div class="mz-cd-stat-label">Scholars &amp; Content</div>
                    <div class="mz-cd-stat-val">
                        {{ $course->enrollments->count() }} enrolled &bull; {{ $lessonCount }} lessons
                    </div>
                    <div class="text-muted" style="font-size: 11px;">
                        {{ $totalDuration > 0 ? round($totalDuration / 60, 1) . ' hrs' : 'Duration n/a' }}
                        @if ($totalReviews > 0)
                            &bull; <i class="fas fa-star text-warning"></i> {{ $averageRating }} ({{ $totalReviews }})
                        @endif
                    </div>
                </div>

                <div class="mz-cd-stat">
                    <div class="mz-cd-stat-label">Media Vault</div>
                    <div class="mz-cd-stat-val">
                        @if ($course->introMediaAsset && $course->introMediaAsset->isHlsReady())
                            <span class="text-success"><i class="fas fa-shield-alt mr-1"></i>Adaptive HLS</span>
                        @elseif (($course->media_assets_count ?? 0) > 0)
                            <span class="text-info"><i class="fas fa-photo-video mr-1"></i>Self-Hosted</span>
                        @else
                            <span class="text-muted">No uploads yet</span>
                        @endif
                    </div>
                    <div class="text-muted" style="font-size: 11px;">
                        {{ $course->media_assets_count ?? 0 }} {{ ($course->media_assets_count ?? 0) === 1 ? 'asset' : 'assets' }} &bull; Updated {{ $course->updated_at->format('M d, Y') }}
                    </div>
                </div>
            </div>
        </div>

        @if ($course->deleted_date || $course->approval_reason || $course->rejection_reason)
            <div class="px-3 pt-2 pb-0">
                @if ($course->deleted_date)
                    <div class="alert alert-warning py-2 px-3 mb-2 small">
                        <i class="fas fa-archive mr-1"></i> Archived on {{ $course->deleted_date->format('M d, Y h:i A') }}
                    </div>
                @endif
                @if ($course->approval_reason)
                    <div class="alert alert-success py-2 px-3 mb-2 small">
                        <strong><i class="fas fa-check-circle mr-1"></i>Approval:</strong> {{ $course->approval_reason }}
                    </div>
                @endif
                @if ($course->rejection_reason)
                    <div class="alert alert-danger py-2 px-3 mb-2 small">
                        <strong><i class="fas fa-times-circle mr-1"></i>Rejection:</strong> {{ $course->rejection_reason }}
                    </div>
                @endif
            </div>
        @endif

        <!-- Native Compact Tabs -->
        <ul class="nav nav-tabs mz-cd-tabs" id="courseTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="description-tab" data-toggle="tab" href="#description" role="tab">
                    <i class="fas fa-align-left mr-1"></i>Overview
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="curriculum-tab" data-toggle="tab" href="#curriculum" role="tab">
                    <i class="fas fa-list-ul mr-1"></i>Curriculum ({{ $course->topics->count() }})
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="instructor-tab" data-toggle="tab" href="#instructor" role="tab">
                    <i class="fas fa-user-tie mr-1"></i>Instructor
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="reviews-tab" data-toggle="tab" href="#reviews" role="tab">
                    <i class="fas fa-star mr-1"></i>Reviews ({{ $totalReviews }})
                </a>
            </li>
        </ul>

        <div class="tab-content mz-cd-body" id="courseTabsContent">
            <!-- Overview Tab (2-column compact layout) -->
            <div class="tab-pane fade show active" id="description" role="tabpanel">
                <div class="row">
                    <div class="col-lg-8 mb-3 mb-lg-0">
                        <h6 class="font-weight-bold text-dark mb-2">Course Description</h6>
                        <div class="mz-cd-desc-box">
                            {!! $course->description ?? '<p class="text-muted mb-0">No description available.</p>' !!}
                        </div>

                        @if ($course->objectives)
                            <h6 class="font-weight-bold text-dark mt-3 mb-2">What Scholars Will Learn</h6>
                            <ul class="list-unstyled mb-0 small">
                                @foreach (explode("\n", $course->objectives) as $objective)
                                    @if (trim($objective))
                                        <li class="mb-1">
                                            <i class="fas fa-check-circle text-success mr-1"></i>{{ trim($objective) }}
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="col-lg-4">
                        <div class="mz-cd-meta-panel">
                            @if ($course->requirements)
                                <div class="mb-3">
                                    <div class="font-weight-bold text-dark mb-1">Requirements</div>
                                    <ul class="list-unstyled mb-0">
                                        @foreach (explode("\n", $course->requirements) as $requirement)
                                            @if (trim($requirement))
                                                <li class="mb-1 text-muted">
                                                    <i class="fas fa-angle-right text-primary mr-1"></i>{{ trim($requirement) }}
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if ($course->tags)
                                <div class="mb-3">
                                    <div class="font-weight-bold text-dark mb-1">Tags</div>
                                    <div class="d-flex flex-wrap" style="gap: 4px;">
                                        @foreach (explode(',', $course->tags) as $tag)
                                            @if (trim($tag))
                                                <span class="badge badge-light border text-dark">{{ trim($tag) }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="font-weight-bold text-dark mb-1">Details</div>
                            <table class="table table-sm table-borderless mb-0" style="font-size: 12px;">
                                <tr>
                                    <td class="pl-0 text-muted">Public:</td>
                                    <td class="pr-0 text-right font-weight-bold">{{ $course->public_course ? 'Yes' : 'No' }}</td>
                                </tr>
                                @if ($course->max_students)
                                    <tr>
                                        <td class="pl-0 text-muted">Max Scholars:</td>
                                        <td class="pr-0 text-right font-weight-bold">{{ $course->max_students }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="pl-0 text-muted">Full Enrollments:</td>
                                    <td class="pr-0 text-right font-weight-bold">{{ $fullAccessCount }}</td>
                                </tr>
                                <tr>
                                    <td class="pl-0 text-muted">Topic-Only:</td>
                                    <td class="pr-0 text-right font-weight-bold">{{ $topicAccessCount }}</td>
                                </tr>
                                <tr>
                                    <td class="pl-0 text-muted">Created:</td>
                                    <td class="pr-0 text-right">{{ $course->created_at->format('M d, Y') }}</td>
                                </tr>
                                @if ($course->schedule_enabled && $course->schedule_date)
                                    <tr>
                                        <td class="pl-0 text-muted">Scheduled:</td>
                                        <td class="pr-0 text-right">{{ $course->schedule_date->format('M d, Y') }}</td>
                                    </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Curriculum Tab -->
            <div class="tab-pane fade" id="curriculum" role="tabpanel">
                @if ($course->topics->count() > 0)
                    <div id="curriculumAccordion">
                        @foreach ($course->topics as $index => $topic)
                            @php
                                $topicBuyers = $course->enrollments->where('course_topic_id', $topic->id)->count();
                                $isTopicFree = $topic->is_free || ($course->pricing_model === 'free');
                            @endphp
                            <div class="mz-cd-topic">
                                <button class="mz-cd-topic-btn" type="button" data-toggle="collapse"
                                    data-target="#collapse{{ $topic->id }}"
                                    aria-expanded="{{ $index === 0 ? 'true' : 'false' }}">
                                    <span>
                                        <i class="fas fa-chevron-right mz-chevron mr-2"></i>
                                        {{ $topic->title }}
                                    </span>
                                    <span class="d-inline-flex flex-wrap align-items-center" style="gap: 5px;">
                                        <span class="badge badge-light border text-dark">{{ $topic->lessons->count() }} lessons</span>
                                        @if ($isTopicFree)
                                            <span class="badge badge-success">Free</span>
                                        @elseif ((float) $topic->price > 0)
                                            <span class="badge badge-dark"><i class="fas fa-lock mr-1"></i>{{ $course->formatPrice($topic->price) }}</span>
                                        @else
                                            <span class="badge badge-warning"><i class="fas fa-lock mr-1"></i>Paid Course</span>
                                        @endif
                                        @if ($topicBuyers > 0)
                                            <span class="badge badge-info">{{ $topicBuyers }} buyers</span>
                                        @endif
                                    </span>
                                </button>
                                <div id="collapse{{ $topic->id }}" class="collapse {{ $index === 0 ? 'show' : '' }}">
                                    @if ($topic->description)
                                        <div class="px-3 py-2 text-muted small bg-white border-top">{{ $topic->description }}</div>
                                    @endif
                                    @forelse ($topic->lessons as $lesson)
                                        @php
                                            $lessonIcon = match ($lesson->lesson_type) {
                                                'text' => 'fa-file-alt text-info',
                                                'pdf' => 'fa-file-pdf text-danger',
                                                'ppt' => 'fa-file-powerpoint text-warning',
                                                'attachment' => 'fa-paperclip text-secondary',
                                                'live' => 'fa-broadcast-tower text-danger',
                                                default => 'fa-play-circle text-primary',
                                            };
                                            $lessonOpen = $lesson->is_preview || $lesson->is_free || $isTopicFree;
                                        @endphp
                                        <div class="mz-cd-lesson-row">
                                            <div>
                                                <i class="fas {{ $lessonIcon }} mr-2"></i>
                                                <span class="text-dark">{{ $lesson->title }}</span>
                                                @if ($lesson->duration)
                                                    <span class="text-muted ml-1">({{ $lesson->duration }}m)</span>
                                                @endif
                                            </div>
                                            <div>
                                                @if ($lesson->is_preview)
                                                    <span class="badge badge-success">Preview</span>
                                                @elseif ($lessonOpen)
                                                    <span class="badge badge-light border text-muted">Free</span>
                                                @else
                                                    <span class="badge badge-warning"><i class="fas fa-lock mr-1"></i>Locked</span>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="px-3 py-2 text-muted small border-top">No lessons in this topic yet.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-light border mb-0 small text-muted">
                        No curriculum topics added yet. Click <strong>Edit</strong> to build lessons.
                    </div>
                @endif
            </div>

            <!-- Instructor Tab -->
            <div class="tab-pane fade" id="instructor" role="tabpanel">
                @if ($course->instructor)
                    <div class="d-flex flex-wrap align-items-start" style="gap: 16px;">
                        @if ($course->instructor->profile_photo)
                            <img src="{{ asset('storage/' . $course->instructor->profile_photo) }}"
                                alt="{{ $course->instructor->name }}"
                                class="rounded-circle border" style="width: 68px; height: 68px; object-fit: cover;">
                        @else
                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center"
                                style="width: 68px; height: 68px;">
                                <i class="fas fa-user fa-lg text-white"></i>
                            </div>
                        @endif
                        <div style="flex: 1; min-width: 220px;">
                            <h6 class="font-weight-bold mb-0">{{ $course->instructor->name }}</h6>
                            @if ($course->instructor->specialization)
                                <div class="small text-muted mb-1">{{ $course->instructor->specialization }}</div>
                            @endif
                            <div class="small text-dark mb-2">
                                <i class="fas fa-envelope text-muted mr-1"></i>{{ $course->instructor->email }}
                                @if ($course->instructor->phone)
                                    &bull; <i class="fas fa-phone text-muted mx-1"></i>{{ $course->instructor->phone }}
                                @endif
                                @if ($course->instructor->years_experience)
                                    &bull; {{ $course->instructor->years_experience }} yrs exp
                                @endif
                            </div>
                            @if ($course->instructor->bio)
                                <p class="small text-muted mb-0">{{ $course->instructor->bio }}</p>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="alert alert-light border mb-0 small text-muted">No instructor assigned.</div>
                @endif
            </div>

            <!-- Reviews Tab -->
            <div class="tab-pane fade" id="reviews" role="tabpanel">
                @if ($totalReviews > 0)
                    <div class="d-flex align-items-center mb-3" style="gap: 12px;">
                        <h4 class="mb-0 font-weight-bold">{{ $averageRating }}</h4>
                        <div class="text-warning">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="{{ $i <= round($averageRating) ? 'fas' : 'far' }} fa-star"></i>
                            @endfor
                        </div>
                        <span class="small text-muted">{{ $totalReviews }} {{ $totalReviews === 1 ? 'review' : 'reviews' }}</span>
                    </div>

                    @foreach ($course->reviews as $review)
                        <div class="border rounded p-2 px-3 mb-2 bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="small font-weight-bold text-dark">
                                    {{ $review->user->name ?? 'Scholar' }}
                                    <span class="text-muted font-weight-normal ml-1">&bull; {{ $review->created_at->format('M d, Y') }}</span>
                                </div>
                                <div class="text-warning small">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="{{ $i <= $review->rating ? 'fas' : 'far' }} fa-star"></i>
                                    @endfor
                                </div>
                            </div>
                            @if ($review->comment)
                                <p class="small text-dark mb-0">{{ $review->comment }}</p>
                            @endif
                            @if ($review->replies->count() > 0)
                                <div class="mt-2 pl-3 border-left border-primary small">
                                    @foreach ($review->replies as $reply)
                                        <div>
                                            <strong>{{ $reply->user->name ?? 'Instructor' }}:</strong>
                                            <span class="text-muted">{{ $reply->reply }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                @else
                    <div class="alert alert-light border mb-0 small text-muted">No reviews yet for this course.</div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function updateStatusColor(selectElement) {
                const $select = $(selectElement);
                const status = $select.val();

                $select.removeClass('bg-success bg-warning bg-secondary bg-dark text-white text-dark');

                switch (status) {
                    case 'published':
                        $select.addClass('bg-success text-white');
                        break;
                    case 'pending':
                        $select.addClass('bg-warning text-dark');
                        break;
                    case 'draft':
                        $select.addClass('bg-secondary text-white');
                        break;
                    case 'archived':
                        $select.addClass('bg-dark text-white');
                        break;
                }
            }

            $(document).ready(function() {
                $('.status-select').each(function() {
                    updateStatusColor(this);
                });

                $(document).on('click', '.approve-course-btn', function() {
                    const courseId = $(this).data('course-id');
                    const courseTitle = $(this).data('course-title');

                    Swal.fire({
                        title: 'Approve Course',
                        html: `
                            <p>Are you sure you want to approve this course?</p>
                            <p><strong>${courseTitle}</strong></p>
                            <textarea id="approve-reason" class="swal2-textarea" placeholder="Enter approval reason (optional)" style="width: -webkit-fill-available; min-height: 90px; margin-top: 8px;"></textarea>
                        `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-check"></i> Approve',
                        cancelButtonText: '<i class="fas fa-times"></i> Cancel',
                        preConfirm: () => ({ reason: document.getElementById('approve-reason').value })
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const form = $('<form>', {
                                method: 'POST',
                                action: '{{ route('admin.courses.approve', ':id') }}'.replace(':id', courseId)
                            });
                            form.append($('<input>', { type: 'hidden', name: '_token', value: '{{ csrf_token() }}' }));
                            if (result.value.reason) {
                                form.append($('<input>', { type: 'hidden', name: 'reason', value: result.value.reason }));
                            }
                            $('body').append(form);
                            form.submit();
                        }
                    });
                });

                $(document).on('click', '.reject-course-btn', function() {
                    const courseId = $(this).data('course-id');
                    const courseTitle = $(this).data('course-title');

                    Swal.fire({
                        title: 'Reject Course',
                        html: `
                            <p>Are you sure you want to reject this course?</p>
                            <p><strong>${courseTitle}</strong></p>
                            <textarea id="reject-reason" class="swal2-textarea" placeholder="Enter rejection reason (optional)" style="width: -webkit-fill-available; min-height: 90px; margin-top: 8px;"></textarea>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#ffc107',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-times"></i> Reject',
                        cancelButtonText: '<i class="fas fa-arrow-left"></i> Cancel',
                        preConfirm: () => ({ reason: document.getElementById('reject-reason').value })
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const form = $('<form>', {
                                method: 'POST',
                                action: '{{ route('admin.courses.reject', ':id') }}'.replace(':id', courseId)
                            });
                            form.append($('<input>', { type: 'hidden', name: '_token', value: '{{ csrf_token() }}' }));
                            if (result.value.reason) {
                                form.append($('<input>', { type: 'hidden', name: 'reason', value: result.value.reason }));
                            }
                            $('body').append(form);
                            form.submit();
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection
