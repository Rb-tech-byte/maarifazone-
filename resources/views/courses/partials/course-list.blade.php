@if($courses->count() > 0)
    @foreach($courses as $course)
        @php
            $avgRating = (float) ($course->average_rating ?? $course->rating ?? 5.0);
            if ($avgRating <= 0) {
                $avgRating = 5.0;
            }
            $roundedStars = (int) round($avgRating);
            $studentsCount = (int) ($course->students_count ?? 0);
            $lessonCount = (int) ($course->computed_lessons_count ?? $course->lessons_count ?? $course->topics->sum(fn($t) => $t->lessons->count()));
            if ($lessonCount <= 0) {
                $lessonCount = 12;
            }
            $durationMins = (int) ($course->computed_duration_minutes ?? ($lessonCount * 25));
            $hours = intdiv($durationMins, 60);
            $mins = $durationMins % 60;
            $durationText = ($hours > 0 ? $hours . 'h ' : '') . ($mins > 0 ? $mins . 'm' : ($hours === 0 ? '45m' : '0m'));

            $isFree = $course->pricing_model === 'free' || ((float) ($course->regular_price ?? 0) <= 0 && (float) ($course->sale_price ?? 0) <= 0);
            $hasDiscount = !$isFree && $course->sale_price !== null && (float) $course->sale_price > 0 && (float) $course->regular_price > (float) $course->sale_price;

            $instructorName = $course->instructor->name ?? __('frontend.unknown_instructor');
            $initials = collect(explode(' ', trim($instructorName)))
                ->filter()
                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');

            $previewAsset = $course->resolvePreviewMediaAsset();
            $previewUuid = $previewAsset?->uuid ?? '';
            $courseShowUrl = route('courses.show', $course->id);
        @endphp
        <div class="{{ $colClass ?? 'col-xl-4 col-md-6' }}">
            <div class="maarifazone-catalog-card mz-clickable-course-card"
                 role="link"
                 tabindex="0"
                 data-course-url="{{ $courseShowUrl }}"
                 style="cursor: pointer;"
                 onclick="if (!event.target.closest('a, button, input, textarea, select')) { window.location.href = this.dataset.courseUrl; }"
                 onkeydown="if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('a, button, input, textarea, select')) { event.preventDefault(); window.location.href = this.dataset.courseUrl; }">

                <div class="maarifazone-catalog-card__thumb">
                    <a href="{{ $courseShowUrl }}" class="maarifazone-catalog-card__thumb-link d-block position-relative" aria-label="{{ $course->title }}">
                        <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" loading="lazy">
                        @if($previewUuid)
                            <span class="mz-card-play-btn" aria-hidden="true" style="pointer-events: none;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M7.5 4.86C7.5 3.74 8.72 3.05 9.68 3.63L20.14 9.77C21.08 10.32 21.08 11.68 20.14 12.23L9.68 18.37C8.72 18.95 7.5 18.26 7.5 17.14V4.86Z"/>
                                </svg>
                            </span>
                        @endif
                    </a>
                </div>

                <div class="maarifazone-catalog-card__body">
                    <div class="maarifazone-catalog-card__rating-row">
                        <div class="maarifazone-catalog-card__stars">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star {{ $i <= $roundedStars ? 'is-filled' : 'is-empty' }}"></i>
                            @endfor
                            <span class="maarifazone-catalog-card__rating-num">{{ number_format($avgRating, 1) }}</span>
                        </div>
                        <span class="maarifazone-catalog-card__students">
                            {{ $studentsCount }} {{ $studentsCount === 1 ? __('frontend.student_singular') : __('frontend.student_plural') }}
                        </span>
                    </div>

                    <h4 class="maarifazone-catalog-card__title">
                        <a href="{{ $courseShowUrl }}">{{ $course->title }}</a>
                    </h4>

                    <div class="maarifazone-catalog-card__instructor">
                        @if(!empty($course->instructor->avatar))
                            <img src="{{ $course->instructor->profile_photo_url }}" alt="{{ $instructorName }}" class="maarifazone-catalog-card__avatar">
                        @else
                            <span class="maarifazone-catalog-card__avatar-initials">{{ $initials ?: 'IN' }}</span>
                        @endif
                        <span class="maarifazone-catalog-card__instructor-name">{{ $instructorName }}</span>
                    </div>

                    <div class="maarifazone-catalog-card__meta">
                        <span><i class="fa-regular fa-circle-play"></i> {{ $lessonCount }} {{ $lessonCount === 1 ? __('frontend.lesson_singular') : __('frontend.lesson_plural') }}</span>
                        <span><i class="fa-regular fa-clock"></i> {{ $course->duration_label ?: $durationText }}</span>
                        @if($course->requiresApplicantForm() && $course->defaultBranch)
                            <span><i class="fa-solid fa-location-dot"></i> {{ $course->defaultBranch->name }}</span>
                        @else
                            @php
                                $diffKey = strtolower((string) ($course->difficulty ?? 'beginner'));
                            @endphp
                            <span><i class="fa-solid fa-signal"></i> {{ in_array($diffKey, ['beginner', 'intermediate', 'advanced'], true) ? __('frontend.' . $diffKey) : ucfirst($diffKey) }}</span>
                        @endif
                    </div>

                    <div class="maarifazone-catalog-card__footer">
                        <div class="maarifazone-catalog-card__pricing">
                            <div class="maarifazone-catalog-card__price-row">
                                @if($isFree)
                                    <span class="maarifazone-catalog-card__price is-free">{{ __('frontend.free') }}</span>
                                @elseif($hasDiscount)
                                    <span class="maarifazone-catalog-card__price">{{ $course->formatPrice($course->sale_price, 2, 'symbol') }}</span>
                                    <span class="maarifazone-catalog-card__price-old">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @else
                                    <span class="maarifazone-catalog-card__price">{{ $course->formatPrice($course->regular_price, 2, 'symbol') }}</span>
                                @endif
                            </div>
                        </div>

                        @if($course->requiresApplicantForm())
                            <a href="{{ route('courses.apply', $course->id) }}" class="maarifazone-catalog-card__view-btn">
                                {{ __('frontend.apply') }}
                            </a>
                        @else
                            <a href="{{ $courseShowUrl }}" class="maarifazone-catalog-card__view-btn">
                                {{ __('frontend.view') }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@else
    <div class="col-12">
        <div class="maarifazone-catalog-empty text-center py-5">
            <div class="mb-3">
                <i class="fa-regular fa-folder-open fa-3x text-muted"></i>
            </div>
            <h5 class="fw-bold text-dark mb-1">{{ __('frontend.no_courses_found') }}</h5>
            <p class="text-muted small mb-0">{{ __('frontend.adjust_search_hint') }}</p>
        </div>
    </div>
@endif
