@extends('layouts.student')

@push('styles')
    @php
        $mzR2PublicDomain = '';
        try {
            $mzR2Cfg = app(\App\Services\MediaVaultService::class)->getRuntimeConfig()['r2'] ?? [];
            if (!empty($mzR2Cfg['enabled']) && !empty($mzR2Cfg['public_domain'])) {
                $mzR2PublicDomain = rtrim((string) $mzR2Cfg['public_domain'], '/');
            }
        } catch (\Throwable $e) {
        }
    @endphp
    @if ($mzR2PublicDomain)
        <link rel="preconnect" href="{{ $mzR2PublicDomain }}" crossorigin />
        <link rel="dns-prefetch" href="{{ $mzR2PublicDomain }}" />
    @endif
    <link href="{{ asset('assets/front/css/video-js.css') }}" rel="stylesheet" />
    <style>
        header, .header-top, .main-header, footer, .footer-section, #back-top, .mouseCursor, .header-2, .mean__menu-wrapper {
            display: none !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
        }
        .course-access-fullscreen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            z-index: 99999;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .course-access-main-container {
            display: flex;
            flex: 1 1 auto;
            min-height: 0;
            height: auto;
            overflow: hidden;
            position: relative;
        }
        .learning-view-wrapper {
            display: flex;
            width: 100%;
            height: 100%;
            min-height: 0;
            position: relative;
        }
        .course-main-content-wrapper {
            flex: 1 1 auto;
            min-width: 0;
            min-height: 0;
            overflow-y: auto !important;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            padding: 24px 28px 110px !important;
            background: #f8fafc !important;
        }
        .course-main-content {
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
        }
        .forum-view-wrapper {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        /* Keep floating Prev/Next neatly anchored bottom-right on desktop — never overlapping locked card text */
        @media (min-width: 992px) {
            .floating-navigation-buttons {
                left: auto !important;
                right: 28px !important;
                bottom: 22px !important;
                transform: none !important;
            }
            .mz-mobile-drawer-header,
            .mz-drawer-backdrop,
            .mz-mobile-drawer-pill {
                display: none !important;
            }
        }

        /* Native Mobile App Drawer & Screen-Fit Experience (<= 991px) */
        @media (max-width: 991px) {
            .course-header-bar {
                padding: 0 10px !important;
                min-height: 56px !important;
                height: 56px !important;
                gap: 8px !important;
                flex-wrap: nowrap !important;
            }
            .course-header-left {
                min-width: 0;
                flex: 1 1 auto;
                gap: 8px !important;
                overflow: hidden;
            }
            .course-header-item-info {
                min-width: 0;
                flex: 1;
                overflow: hidden;
            }
            .course-header-play-icon,
            .course-header-duration {
                display: none !important;
            }
            .course-header-title {
                display: block;
                font-size: 13.5px !important;
                font-weight: 700;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .course-header-center {
                flex-grow: 0 !important;
                flex-shrink: 0;
            }
            .course-header-tabs {
                padding: 2px !important;
            }
            .course-header-tabs a {
                padding: 5px 10px !important;
                font-size: 11.5px !important;
            }
            .course-header-tabs a span {
                display: none;
            }
            .course-header-right {
                flex-shrink: 0;
                gap: 6px !important;
            }
            .course-header-link {
                padding: 6px 9px !important;
                font-size: 12px !important;
            }
            .course-header-link .mz-back-label {
                display: none;
            }
            .sidebar-toggle-btn {
                width: 36px !important;
                height: 36px !important;
                border-radius: 10px !important;
                flex-shrink: 0;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
            }

            /* Full-height App Slide-Over Drawer */
            .mz-drawer-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(15, 23, 42, 0.55);
                backdrop-filter: blur(2px);
                z-index: 100010;
            }
            .mz-drawer-backdrop.open {
                display: block;
            }
            .course-sidebar-wrapper {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                bottom: 0 !important;
                width: min(86vw, 340px) !important;
                max-width: 100vw !important;
                z-index: 100020 !important;
                background: #f8fafc !important;
                transform: translateX(-100%) !important;
                transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1) !important;
                box-shadow: 4px 0 28px rgba(15, 23, 42, 0.28) !important;
                display: flex !important;
                flex-direction: column !important;
            }
            .course-sidebar-wrapper.open {
                transform: translateX(0) !important;
            }
            .mz-mobile-drawer-header {
                display: flex !important;
                align-items: center;
                justify-content: space-between;
                gap: 10px;
                padding: 12px 14px;
                background: #0f172a;
                color: #ffffff;
                flex-shrink: 0;
            }
            .mz-mobile-drawer-header__title {
                min-width: 0;
                flex: 1;
                font-size: 13.5px;
                font-weight: 700;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .mz-mobile-drawer-close {
                width: 32px;
                height: 32px;
                border-radius: 8px;
                border: 1px solid rgba(255,255,255,0.2);
                background: rgba(255,255,255,0.1);
                color: #ffffff;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                flex-shrink: 0;
            }
            .course-sidebar {
                padding: 12px !important;
                flex: 1 1 auto;
                min-height: 0;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch;
            }
            .course-main-content-wrapper {
                width: 100% !important;
                padding: 12px 12px 86px !important;
            }

            /* Native App Bottom Bar for Mobile Navigation */
            .floating-navigation-buttons {
                position: fixed !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                top: auto !important;
                transform: none !important;
                border-radius: 0 !important;
                border: 0 !important;
                border-top: 1px solid #e2e8f0 !important;
                padding: 8px 14px calc(8px + env(safe-area-inset-bottom, 0px)) !important;
                justify-content: space-between !important;
                background: rgba(255, 255, 255, 0.98) !important;
                backdrop-filter: blur(8px);
                box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.08) !important;
                z-index: 100005 !important;
            }
            .floating-nav-btn {
                width: 40px !important;
                height: 40px !important;
                font-size: 14px !important;
            }
            .mz-mobile-drawer-pill {
                display: inline-flex !important;
                align-items: center;
                gap: 6px;
                padding: 8px 14px;
                border-radius: 999px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #0f172a;
                font-size: 12.5px;
                font-weight: 700;
                cursor: pointer;
            }
        }
        
        .course-header-center {
            display: flex;
            justify-content: center;
            flex-grow: 1;
        }
        .course-header-tabs {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            background: rgba(255,255,255,0.15);
            border-radius: 30px;
            padding: 4px;
        }
        .course-header-tabs li {
            margin: 0;
        }
        .course-header-tabs a {
            display: block;
            padding: 6px 18px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        .course-header-tabs a:hover {
            color: #fff;
            background: rgba(255,255,255,0.05);
        }
        .course-header-tabs li.active a {
            background: #fff;
            color: #0f172a;
        }
        
        /* Premium Forum UI Styles */
        .forum-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
            background: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .forum-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.06);
        }
        .forum-badge-pinned {
            background: #fff3cd;
            color: #856404;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
        .forum-badge-announcement {
            background: #cce5ff;
            color: #c97406;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
        }
        .forum-btn-like {
            color: #6c757d;
            border: 1px solid #dee2e6;
            background: none;
            border-radius: 20px;
            padding: 4px 15px;
            font-size: 12px;
            transition: all 0.2s;
        }
        .forum-btn-like:hover {
            background: #f8f9fa;
        }
        .forum-btn-like.liked {
            background: #e2f0fd;
            color: #f99f1e;
            border-color: #b8daff;
        }
        .forum-post-meta {
            font-size: 12px;
            color: #6c757d;
        }
        .reply-card {
            border-left: 3px solid #dee2e6;
            background: #fdfdfd;
        }
        .reply-card.moderator-reply {
            border-left: 3px solid var(--theme);
            background: #f8fbff;
        }
    </style>
@endpush

@section('content')
    <!-- Course Access Full Screen -->
    <div class="course-access-fullscreen">
        <!-- Course Header Bar -->
        <div class="course-header-bar">
            <div class="course-header-left">
                <button class="sidebar-toggle-btn" id="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="course-header-item-info">
                    <i id="current-item-icon" class="fas fa-play-circle course-header-play-icon"></i>
                    <span id="current-item-title"
                        class="course-header-title">{{ $currentItem->title ?? __('student.loading') }}</span>
                    <span id="current-item-duration" class="course-header-duration" style="{{ $currentItemDurationFormatted ? '' : 'display:none;' }}">{{ $currentItemDurationFormatted ? '(' . $currentItemDurationFormatted . ' min)' : '' }}</span>
                </div>
            </div>
            
            <div class="course-header-center">
                <ul class="course-header-tabs">
                    <li class="active" id="tab-learning"><a href="javascript:void(0)" onclick="switchTab('learning')" title="{{ __('student.curriculum') ?? 'Curriculum' }}"><i class="fas fa-graduation-cap"></i> <span>{{ __('student.curriculum') ?? 'Curriculum' }}</span></a></li>
                    <li id="tab-forum"><a href="javascript:void(0)" onclick="switchTab('forum')" title="{{ __('student.discussion_forum') ?? 'Forum' }}"><i class="fas fa-comments"></i> <span>{{ __('student.discussion_forum') ?? 'Forum' }}</span></a></li>
                </ul>
            </div>

            <div class="course-header-right d-flex align-items-center gap-3">
                @php
                    $summary = $progressSummary ?? ['completed_items' => 0, 'total_items' => 0, 'percentage' => 0];
                @endphp
                <div class="d-none d-md-flex align-items-center gap-2 px-3 py-1 rounded-pill" style="background: rgba(255, 255, 255, 0.12); min-width: 170px;">
                    <div class="progress flex-grow-1" style="height: 6px; width: 72px; background: rgba(255,255,255,0.2);">
                        <div id="course-progress-bar" class="progress-bar bg-success" role="progressbar" style="width: {{ $summary['percentage'] }}%;" aria-valuenow="{{ $summary['percentage'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <span id="course-progress-text" class="small text-white fw-semibold" style="white-space: nowrap;">{{ $summary['completed_items'] }}/{{ $summary['total_items'] }} ({{ $summary['percentage'] }}%)</span>
                </div>
                <a href="{{ route('student.my-courses') }}" class="course-header-link" title="{{ __('student.go_to_course_home') }}">
                    <i class="fas fa-arrow-left"></i> <span class="mz-back-label">{{ __('student.go_to_course_home') }}</span>
                </a>
            </div>
        </div>

        <!-- Main Container -->
        <div class="course-access-main-container">
            <!-- Mobile App Drawer Backdrop -->
            <div class="mz-drawer-backdrop" id="mz-drawer-backdrop"></div>

            <!-- Learning View (Sidebar + Main Content) -->
            <div class="learning-view-wrapper" id="learning-view-wrapper">
                <!-- Sidebar / Mobile Drawer -->
                <div class="course-sidebar-wrapper" id="course-sidebar-wrapper">
                    <div class="mz-mobile-drawer-header">
                        <div class="mz-mobile-drawer-header__title">
                            <i class="fas fa-list-ul mr-1 text-warning"></i> {{ $course->title }}
                        </div>
                        <button type="button" class="mz-mobile-drawer-close" id="mz-drawer-close-btn" aria-label="Close modules menu">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="course-sidebar" id="course-sidebar">
                        @include('student.course-access.partials.sidebar')
                    </div>
                </div>

                <!-- Main Content -->
                <div class="course-main-content-wrapper" id="main-content-wrapper">
                    <div class="course-main-content" id="main-content">
                        @if (!empty($isCurrentItemLocked) && $currentItem)
                            @include('student.course-access.partials.locked-content', [
                                'course' => $course,
                                'topic'  => $currentItem->topic,
                                'lesson' => $currentItem,
                            ])
                        @elseif ($currentItem)
                            @include('student.course-access.partials.lesson-content', [
                                'lesson' => $currentItem,
                                'progress' => $userProgress[$currentItem->id] ?? null,
                                'videoData' => $initialLessonVideoData ?? null,
                            ])
                        @endif
                    </div>
                </div>
            </div>

            <!-- Forum View Wrapper -->
            <div class="forum-view-wrapper" id="forum-view-wrapper" style="display: none; width: 100%; height: 100%; overflow-y: auto; background: #f8f9fa;">
                <div class="container-fluid py-4 px-md-5" style="max-width: 1200px;">
                    <div id="forum-container">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2">{{ __('student.loading_discussions') ?? 'Loading discussions...' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Navigation Buttons (Desktop bottom-right / Mobile native app bottom bar) -->
        <div class="floating-navigation-buttons">
            <button id="prev-btn" class="floating-nav-btn" title="{{ __('student.previous') }}">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button type="button" id="mobile-drawer-btn" class="mz-mobile-drawer-pill" aria-label="{{ __('student.modules_label') }}">
                <i class="fas fa-bars"></i> {{ __('student.modules_label') }} ({{ $summary['completed_items'] }}/{{ $summary['total_items'] }})
            </button>
            <button id="next-btn" class="floating-nav-btn" title="{{ __('student.next') }}">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/front/js/video.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/videojs-http-streaming.min.js') }}"></script>
        <script>
            const courseId = {{ $course->id }};
            let currentItemId = {{ $currentItem->id ?? 0 }};
            let currentItemType = '{{ $currentItemType }}';
            let currentNavigation = @json($navigation ?? []);
            let videoPlayer = null;
            
            function switchTab(tab) {
                if (tab === 'learning') {
                    $('#forum-view-wrapper').hide();
                    $('#learning-view-wrapper').css('display', 'flex');
                    $('.floating-navigation-buttons').show();
                    $('#tab-forum').removeClass('active');
                    $('#tab-learning').addClass('active');
                } else if (tab === 'forum') {
                    $('#learning-view-wrapper').hide();
                    $('#forum-view-wrapper').show();
                    $('.floating-navigation-buttons').hide();
                    $('#tab-learning').removeClass('active');
                    $('#tab-forum').addClass('active');
                    // Trigger discussions loading
                    loadDiscussions();
                }
            }
        </script>
        <script src="{{ asset('assets/front/js/student/course-access.js') }}"></script>
    @endpush
@endsection
