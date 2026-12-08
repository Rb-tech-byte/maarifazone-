@php
    // Reusable Component Safety: only render when invoked from the portal layout shell
    if (empty($fromLayout)) {
        return;
    }

    $user = $user ?? auth()->user();

    $inLearningGroup = request()->routeIs([
        'student.my-courses*',
        'student.live-classes.*',
        'student.community.*',
    ]);

    $inBillingGroup = request()->routeIs([
        'student.payments*',
    ]);

    $inSupportGroup = request()->routeIs([
        'student.ai-chat.*',
        'student.notifications.*',
        'student.tickets.*',
        'student.help.*',
    ]);
@endphp

<aside class="maarifazone-portal-sidebar" id="maarifazonePortalSidebar">
    <ul class="out-sidebar-nav">
        <li class="out-nav-item">
            <a href="{{ route('student.dashboard') }}" class="out-nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-gauge"></i>
                <span>{{ __('student.nav_dashboard') }}</span>
            </a>
        </li>

        {{-- My Maarifa Learning --}}
        <li class="out-nav-item">
            <button type="button"
                class="out-nav-link out-nav-toggle {{ $inLearningGroup ? 'group-active' : '' }}"
                data-bs-toggle="collapse"
                data-bs-target="#studentLearningMenu"
                aria-expanded="{{ $inLearningGroup ? 'true' : 'false' }}">
                <i class="fa-solid fa-book-open"></i>
                <span>{{ __('student.nav_my_learning') }}</span>
                <i class="fa-solid fa-chevron-right out-nav-chevron"></i>
            </button>
            <div class="collapse {{ $inLearningGroup ? 'show' : '' }}" id="studentLearningMenu">
                <ul class="out-nav-submenu">
                    <li>
                        <a href="{{ route('student.my-courses') }}" class="out-nav-link {{ request()->routeIs('student.my-courses*') ? 'active' : '' }}">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span>{{ __('student.nav_my_online_courses') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.live-classes.index') }}" class="out-nav-link {{ request()->routeIs('student.live-classes.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-video"></i>
                            <span>{{ __('student.nav_live_classes') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.community.index') }}" class="out-nav-link {{ request()->routeIs('student.community.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-comments"></i>
                            <span>{{ __('student.nav_learner_discussions') }}</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        {{-- Payments --}}
        <li class="out-nav-item">
            <a href="{{ route('student.payments') }}" class="out-nav-link {{ $inBillingGroup ? 'active' : '' }}">
                <i class="fa-solid fa-receipt"></i>
                <span>{{ __('student.nav_payment_history') }}</span>
            </a>
        </li>

        {{-- Support & Tools --}}
        <li class="out-nav-item">
            <button type="button"
                class="out-nav-link out-nav-toggle {{ $inSupportGroup ? 'group-active' : '' }}"
                data-bs-toggle="collapse"
                data-bs-target="#studentSupportMenu"
                aria-expanded="{{ $inSupportGroup ? 'true' : 'false' }}">
                <i class="fa-solid fa-headset"></i>
                <span>{{ __('student.nav_support_tools') }}</span>
                <i class="fa-solid fa-chevron-right out-nav-chevron"></i>
            </button>
            <div class="collapse {{ $inSupportGroup ? 'show' : '' }}" id="studentSupportMenu">
                <ul class="out-nav-submenu">
                    <li>
                        <a href="{{ route('student.tickets.index') }}" class="out-nav-link {{ request()->routeIs('student.tickets.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-headset"></i>
                            <span>{{ __('student.nav_admin_support_desk') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.ai-chat.index') }}" class="out-nav-link {{ request()->routeIs('student.ai-chat.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-robot"></i>
                            <span>{{ __('student.nav_ai_study_assistant') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.notifications.index') }}" class="out-nav-link {{ request()->routeIs('student.notifications.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-bell"></i>
                            <span>{{ __('student.nav_notifications') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.tickets.index') }}" class="out-nav-link {{ request()->routeIs('student.tickets.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-life-ring"></i>
                            <span>{{ __('student.nav_support_desk') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('student.help.index') }}" class="out-nav-link {{ request()->routeIs('student.help.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-question"></i>
                            <span>{{ __('student.nav_online_help') }}</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
    </ul>
</aside>
