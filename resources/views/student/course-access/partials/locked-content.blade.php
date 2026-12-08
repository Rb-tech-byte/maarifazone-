<div class="mz-locked-module-wrapper p-3 p-sm-4 p-md-5 text-center">
    {{-- Padlock Icon with Glow --}}
    <div class="mb-3">
        <div class="mz-locked-icon-circle d-inline-flex align-items-center justify-content-center rounded-circle">
            <i class="fas fa-lock"></i>
        </div>
    </div>

    {{-- Topic & Lesson Header --}}
    <div class="mb-2">
        <span class="badge badge-warning text-dark px-3 py-1 font-weight-bold" style="font-size: 11.5px; border-radius: 20px;">
            <i class="fas fa-lock mr-1"></i> {{ __('student.premium_paid_module') }}
        </span>
    </div>

    <h2 class="mz-locked-title text-dark font-weight-bold mb-2">
        {{ $lesson->title }}
    </h2>

    <p class="mz-locked-subtitle text-muted mb-3 mb-md-4">
        {!! __('student.locked_lesson_intro', ['topic' => '<strong class="text-dark">' . e($topic->title ?? __('student.topic')) . '</strong>']) !!}
    </p>

    @php
        $hasTopicStandalonePrice = $topic && (float) ($topic->price ?? 0) > 0;
        $courseEffectivePrice = (float) ($course->sale_price ?: ($course->regular_price ?? 0));
    @endphp

    {{-- Unlock Option Cards --}}
    <div class="row text-left my-3 my-md-4 justify-content-center">
        @if ($hasTopicStandalonePrice)
            {{-- Option 1: Unlock Topic Only --}}
            <div class="col-12 col-md-6 mb-3 mb-md-0">
                <div class="card h-100 border mz-unlock-option-card" style="border-color: #cbd5e1 !important; background: #f8fafc;">
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge badge-info px-2 py-1" style="font-size: 11px;">{{ __('student.module_access_badge') }}</span>
                                <i class="fas fa-layer-group text-primary"></i>
                            </div>
                            <h5 class="font-weight-bold text-dark mb-1" style="font-size: 16px;">{{ __('student.unlock_this_topic_only') }}</h5>
                            <p class="text-muted small mb-3">
                                {!! __('student.unlock_topic_desc', ['topic' => '<em>' . e(Str::limit($topic->title, 44)) . '</em>']) !!}
                            </p>
                            <div class="mz-unlock-price font-weight-bold text-dark mb-3">
                                {{ $course->formatPrice($topic->price) }}
                            </div>
                        </div>
                        <a href="{{ route('courses.checkout', ['id' => $course->id, 'topic_id' => $topic->id]) }}"
                           class="btn btn-primary btn-block py-2 font-weight-bold"
                           style="background: #0f172a; border-color: #0f172a; border-radius: 8px;">
                            <i class="fas fa-unlock-alt mr-1"></i> {{ __('student.pay_unlock_this_module') }}
                        </a>
                    </div>
                </div>
            </div>
        @endif

        {{-- Option 2: Unlock Entire Course --}}
        <div class="col-12 {{ $hasTopicStandalonePrice ? 'col-md-6' : 'col-md-8' }}">
            <div class="card h-100 border position-relative overflow-hidden mz-unlock-option-card"
                 style="border: 2px solid #0f172a !important; background: #ffffff; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);">
                @if ($hasTopicStandalonePrice)
                    <div class="position-absolute bg-warning text-dark font-weight-bold px-3 py-1"
                         style="top: 0; right: 0; font-size: 10px; border-bottom-left-radius: 8px;">
                        {{ __('student.best_value') }}
                    </div>
                @endif
                <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge badge-dark px-2 py-1" style="font-size: 11px; background: #0f172a;">{{ __('student.full_course_access_badge') }}</span>
                            <i class="fas fa-graduation-cap text-warning"></i>
                        </div>
                        <h5 class="font-weight-bold text-dark mb-1" style="font-size: 16px;">{{ __('student.unlock_complete_course') }}</h5>
                        <p class="text-muted small mb-3">
                            {{ __('student.unlock_course_desc', ['count' => $course->topics->count()]) }}
                        </p>
                        <div class="mz-unlock-price font-weight-bold text-dark mb-3">
                            <span>{{ $course->formatPrice($courseEffectivePrice) }}</span>
                            @if ($course->sale_price && $course->regular_price > $course->sale_price)
                                <small class="text-muted d-inline-block ml-1" style="font-size: 13px; text-decoration: line-through;">
                                    {{ $course->formatPrice($course->regular_price) }}
                                </small>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('courses.checkout', $course->id) }}"
                       class="btn btn-warning text-dark btn-block py-2 font-weight-bold"
                       style="border-radius: 8px;">
                        <i class="fas fa-bolt mr-1"></i> {{ __('student.enroll_pay_online') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Trust / Help Footnote --}}
    <div class="text-muted small pt-2 border-top">
        <i class="fas fa-shield-alt text-success mr-1"></i> {{ __('student.secure_checkout_footnote') }}
    </div>
</div>
<style>
    .mz-locked-module-wrapper {
        width: 100%;
        max-width: 820px;
        margin: 12px auto 24px;
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 8px 24px -6px rgba(15, 23, 42, 0.08);
    }
    .mz-locked-icon-circle {
        width: 64px;
        height: 64px;
        background: #fef3c7;
        color: #d97706;
        font-size: 26px;
        box-shadow: 0 0 0 10px rgba(254, 243, 199, 0.5);
    }
    .mz-locked-title { font-size: 22px; line-height: 1.3; }
    .mz-locked-subtitle { font-size: 14px; max-width: 560px; margin-left: auto; margin-right: auto; }
    .mz-unlock-option-card { border-radius: 12px; }
    .mz-unlock-price { font-size: 22px; line-height: 1.25; word-break: break-word; }
    @media (max-width: 576px) {
        .mz-locked-module-wrapper { margin: 4px auto 16px; border-radius: 12px; }
        .mz-locked-icon-circle { width: 52px; height: 52px; font-size: 20px; box-shadow: 0 0 0 8px rgba(254, 243, 199, 0.45); }
        .mz-locked-title { font-size: 18px; }
        .mz-locked-subtitle { font-size: 13px; }
        .mz-unlock-price { font-size: 19px; }
    }
</style>
