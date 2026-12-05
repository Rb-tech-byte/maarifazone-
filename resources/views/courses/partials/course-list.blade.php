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
            $discountPercent = $hasDiscount
                ? max(1, (int) round(((($course->regular_price - $course->sale_price) / $course->regular_price) * 100)))
                : 0;

            $instructorName = $course->instructor->name ?? __('frontend.unknown_instructor');
            $initials = collect(explode(' ', trim($instructorName)))
                ->filter()
                ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');

            $previewAsset = $course->resolvePreviewMediaAsset();
            $previewUuid = $previewAsset?->uuid ?? '';
            $previewConfigUrl = $previewUuid ? route('media.player.config', ['uuid' => $previewUuid]) : '';
            $previewHlsUrl = ($previewAsset && $previewAsset->isHlsReady()) ? route('media.hls.playlist', ['uuid' => $previewUuid]) : '';
            $previewStreamUrl = $previewUuid ? route('media.stream', ['uuid' => $previewUuid]) : '';
            $courseShowUrl = route('courses.show', $course->id);
        @endphp
        <div class="{{ $colClass ?? 'col-xl-4 col-md-6' }}">
            <div class="maarifazone-catalog-card mz-course-card-player"
                 data-mz-card-player="1"
                 data-course-id="{{ $course->id }}"
                 data-course-url="{{ $courseShowUrl }}"
                 data-course-title="{{ $course->title }}"
                 data-poster="{{ $course->thumbnail }}"
                 data-asset-uuid="{{ $previewUuid }}"
                 data-config-url="{{ $previewConfigUrl }}"
                 data-hls-url="{{ $previewHlsUrl }}"
                 data-stream-url="{{ $previewStreamUrl }}">

                <div class="maarifazone-catalog-card__thumb mz-card-thumb-stage">
                    <div class="mz-card-poster-view">
                        <a href="{{ $courseShowUrl }}" class="maarifazone-catalog-card__thumb-link">
                            <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" loading="lazy">
                        </a>

                        <div class="maarifazone-catalog-card__badges-tl">
                            @if($course->category)
                                <span class="maarifazone-catalog-card__badge-cat">{{ $course->category }}</span>
                            @endif
                            <span class="maarifazone-catalog-card__badge-cat" style="background:#f99f1e;color:#fff;">Online</span>
                        </div>

                        <div class="maarifazone-catalog-card__badges-tr">
                            @if($isFree)
                                <span class="maarifazone-catalog-card__badge-free">{{ __('frontend.free') }}</span>
                            @elseif($hasDiscount)
                                <span class="maarifazone-catalog-card__badge-discount">-{{ $discountPercent }}%</span>
                            @elseif($course->is_live_course)
                                <span class="maarifazone-catalog-card__badge-discount">Live</span>
                            @endif
                        </div>

                        @if($previewUuid)
                            <button type="button"
                                    class="mz-card-play-btn"
                                    data-mz-card-play
                                    title="Preview {{ $course->title }}"
                                    aria-label="Preview {{ $course->title }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M7.5 4.86C7.5 3.74 8.72 3.05 9.68 3.63L20.14 9.77C21.08 10.32 21.08 11.68 20.14 12.23L9.68 18.37C8.72 18.95 7.5 18.26 7.5 17.14V4.86Z"/>
                                </svg>
                            </button>
                        @endif

                        <button type="button"
                                class="maarifazone-catalog-card__wish-btn mz-card-share-trigger"
                                data-mz-card-share="link"
                                title="Share or embed {{ $course->title }}"
                                aria-label="Share {{ $course->title }}">
                            <i class="fa-solid fa-share-nodes"></i>
                        </button>
                    </div>

                    <!-- Inline Video Stage (replaces card thumbnail in-place, zero floating modal) -->
                    <div class="mz-card-player-stage d-none" data-mz-card-stage></div>
                </div>

                <!-- Slim Integrated Card Control Bar (visible only while playing inside this card) -->
                <div class="mz-card-cinema-bar d-none" data-mz-card-bar>
                    <div class="mz-card-cinema-bar__left">
                        <span class="mz-card-cinema-bar__dot" aria-hidden="true"></span>
                        <select class="mz-card-mini-select" data-mz-card-speed title="Playback speed" aria-label="Playback speed">
                            <option value="0.75">0.75&times;</option>
                            <option value="1" selected>1&times;</option>
                            <option value="1.25">1.25&times;</option>
                            <option value="1.5">1.5&times;</option>
                            <option value="2">2&times;</option>
                        </select>
                        <select class="mz-card-mini-select d-none" data-mz-card-quality title="Video quality" aria-label="Video quality">
                            <option value="auto" selected>Auto &middot; HD</option>
                        </select>
                    </div>
                    <div class="mz-card-cinema-bar__right">
                        <button type="button" class="mz-card-mini-btn" data-mz-card-share="link" title="Share link" aria-label="Share link">
                            <i class="fa-solid fa-share-nodes"></i>
                        </button>
                        @if($previewUuid)
                            <button type="button" class="mz-card-mini-btn" data-mz-card-share="embed" title="Embed code" aria-label="Embed code">
                                <i class="fa-solid fa-code"></i>
                            </button>
                        @endif
                        <button type="button" class="mz-card-mini-btn" data-mz-card-close title="Close preview" aria-label="Close preview">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <!-- Compact Inline Share & Embed Tray (opens cleanly inside the card — zero floating modal) -->
                <div class="mz-card-share-tray d-none" data-mz-card-share-tray>
                    <div class="mz-card-share-tray__head">
                        <div class="mz-card-share-tabs">
                            <button type="button" class="mz-card-share-tab is-active" data-mz-card-tab="link">
                                <i class="fa-solid fa-link me-1"></i> Share
                            </button>
                            @if($previewUuid)
                                <button type="button" class="mz-card-share-tab" data-mz-card-tab="embed">
                                    <i class="fa-solid fa-code me-1"></i> Embed
                                </button>
                            @endif
                        </div>
                        <button type="button" class="mz-card-mini-btn" data-mz-card-share-close aria-label="Close share options">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div data-mz-card-pane="link">
                        <div class="mz-card-share-row">
                            <input type="text" class="mz-card-share-input" data-mz-card-share-input readonly value="{{ $courseShowUrl }}">
                            <button type="button" class="mz-card-copy-btn" data-mz-card-copy="link">Copy</button>
                        </div>
                        <div class="mz-card-share-socials" data-mz-card-socials></div>
                    </div>

                    @if($previewUuid)
                        <div class="d-none" data-mz-card-pane="embed">
                            <div class="mz-card-share-row">
                                <textarea class="mz-card-embed-input" data-mz-card-embed-input readonly rows="2"></textarea>
                                <button type="button" class="mz-card-copy-btn" data-mz-card-copy="embed">Copy</button>
                            </div>
                        </div>
                    @endif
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
                            {{ $studentsCount }} {{ $studentsCount === 1 ? 'student' : 'students' }}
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
                        <span><i class="fa-regular fa-circle-play"></i> {{ $lessonCount }} {{ $lessonCount === 1 ? 'lesson' : 'lessons' }}</span>
                        <span><i class="fa-regular fa-clock"></i> {{ $course->duration_label ?: $durationText }}</span>
                        @if($course->requiresApplicantForm() && $course->defaultBranch)
                            <span><i class="fa-solid fa-location-dot"></i> {{ $course->defaultBranch->name }}</span>
                        @else
                            <span><i class="fa-solid fa-signal"></i> {{ ucfirst($course->difficulty ?? 'Beginner') }}</span>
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
                                Apply
                            </a>
                        @else
                            <a href="{{ $courseShowUrl }}" class="maarifazone-catalog-card__view-btn">
                                View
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
            <p class="text-muted small mb-0">Try adjusting your search or filter criteria to find more courses.</p>
        </div>
    </div>
@endif
