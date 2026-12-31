@php
    $currentRoute = Route::currentRouteName();
    $user = auth()->guard('stakeholder')->user();
@endphp

<div class="main-menu menu-fixed menu-light menu-accordion menu-shadow" data-scroll-to-active="true">
    <div class="navbar-header">
        <ul class="nav navbar-nav flex-row">
            <li class="nav-item mr-auto">
                <a class="navbar-brand" href="/">
                    <div class="brand-logo"></div>
                </a>
            </li>
            <li class="nav-item nav-toggle">
                <a class="nav-link modern-nav-toggle pr-0" data-toggle="collapse">
                    <i class="bx bx-x d-block d-xl-none font-medium-4 primary"></i>
                    <i class="toggle-icon bx bx-disc font-medium-4 d-none d-xl-block primary" data-ticon="bx-disc"></i>
                </a>
            </li>
        </ul>
    </div>

    <div class="shadow-bottom"></div>

    <div>
        <a class="navbar-brand" href="/">
            <img style="text-align: center; width:30%; display: block; margin-left: 80px; margin-right: auto;" class="logo" src="{{ asset('frontend/img/logo.png') }}">
        </a>
    </div>
    <br><br>

    <div class="main-menu-content">
        <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation" data-icon-style="lines">

            <li class="nav-item {{ $currentRoute === 'stakeholders.dashboard' ? 'active' : '' }}">
                <a href="{{ route('stakeholders.dashboard') }}">
                    <i class="fa fa-desktop" aria-hidden="true"></i>
                    <span class="menu-title" data-i18n="User">Dashboard</span>
                </a>
            </li>

            @if(finStakeholders($user))
                <li class="nav-item {{ $currentRoute === 'stakeholders.financial.report' ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.financial.report') }}">
                        <i class="fa fa-file" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Financial Reports</span>
                    </a>
                </li>

            @endif
            @if(!finStakeholders($user))
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.reports') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.reports.index') }}">
                        <i class="fa fa-file" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Monthly Reports</span>
                    </a>
                </li>
                @if(in_array((int) $user->role_id, zoneStakeholders(), true))
                    <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.chapters.') ? 'active' : '' }}">
                        <a href="{{ route('stakeholders.chapters.index') }}">
                            <i class="fa fa-university" aria-hidden="true"></i>
                            <span class="menu-title" data-i18n="User">My Chapters</span>
                        </a>
                    </li>
                @endif
                <li class="nav-item has-sub {{ Str::startsWith($currentRoute, 'stakeholders.award.') ? 'open is_shown' : '' }}">
                    <a href="#">
                        <i class="fa fa-graduation-cap" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Education Awards</span>
                    </a>
                    <ul class="menu-content">
                        <li class="{{ $currentRoute === 'stakeholders.award.etf' ? 'active' : '' }}">
                            <a href="{{ route('stakeholders.award.etf') }}"><i class="fa fa-book" aria-hidden="true"></i><span class="menu-item">ETF</span></a>
                        </li>
                        <li class="{{ $currentRoute === 'stakeholders.award.go' ? 'active' : '' }}">
                            <a href="{{ route('stakeholders.award.go') }}"><i class="fa fa-star" aria-hidden="true"></i><span class="menu-item">First Class Awards</span></a>
                        </li>
                    </ul>
                </li>
            @endif

            @php
                $appraisalService = app(\App\Services\AppraisalService::class);
                $appraisalAccess = $appraisalService->dashboardAccess($user);
                $canAccessMyAppraisal = (bool) ($appraisalAccess['my_appraisal'] ?? false);
                $canAccessEvaluations = (bool) ($appraisalAccess['evaluations'] ?? false);
            @endphp

            @if($canAccessMyAppraisal)
                <li class="nav-item {{ $currentRoute === 'stakeholders.appraisal.my' ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.appraisal.my') }}">
                        <i class="fa fa-pen-to-square" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Self Appraisal</span>
                    </a>
                </li>
            @endif

            @if($canAccessEvaluations)
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.appraisal.evaluations') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.appraisal.evaluations') }}">
                        <i class="fa fa-users-gear" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Evaluations</span>
                    </a>
                </li>
            @endif

            @if(in_array($user->role_id, chapterStakeholders()))
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.users') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.users.index') }}">
                        <i class="fa fa-users" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Chapter Members</span>
                    </a>
                </li>
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.alumni') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.alumni.index') }}">
                        <i class="fa fa-graduation-cap" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Chapter Alumni</span>
                    </a>
                </li>
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.chapters') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.chapters.edit', $user->chapter_id) }}">
                        <i class="fa fa-thumb-tack" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Chapter Details</span>
                    </a>
                </li>
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.gallery') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.gallery.index') }}">
                        <i class="fa fa-picture-o" aria-hidden="true"></i>
                        <span class="menu-title">Campus Gallery</span>
                    </a>
                </li>
                @if($user->role?->slug === 'chapter-representative')
                    <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.needs') ? 'active' : '' }}">
                        <a href="{{ route('stakeholders.needs.index') }}">
                            <i class="fa fa-heart" aria-hidden="true"></i>
                            <span class="menu-title">Campus Needs</span>
                        </a>
                    </li>
                    <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.enquiries') ? 'active' : '' }}">
                        <a href="{{ route('stakeholders.enquiries.index') }}">
                            <i class="fa fa-envelope-o" aria-hidden="true"></i>
                            <span class="menu-title">Enquiries</span>
                        </a>
                    </li>
                @endif
            @endif

            @if($user->hasPermission('blog.view') || $user->hasPermission('blog.create') || $user->hasPermission('blog.manage-own'))
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.blog') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.blog.posts.index') }}">
                        <i class="fa fa-newspaper-o" aria-hidden="true"></i>
                        <span class="menu-title" data-i18n="User">Posts</span>
                    </a>
                </li>
                <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.events') ? 'active' : '' }}">
                    <a href="{{ route('stakeholders.events.posts.index') }}">
                        <i class="fa fa-calendar-o" aria-hidden="true"></i>
                        <span class="menu-title">Programs &amp; Events</span>
                    </a>
                </li>
            @endif

            <li class="nav-item {{ Str::startsWith($currentRoute, 'stakeholders.profile') ? 'active' : '' }}">
                <a href="{{ route('stakeholders.profile') }}">
                    <i class="fa fa-user-o" aria-hidden="true"></i>
                    <span class="menu-title" data-i18n="User">My Profile</span>
                </a>
            </li>

        </ul>
    </div>
</div>
