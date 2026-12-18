<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALERTA - @yield('page-title', __('Flood Hazard Reporting'))</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        :root {
            --primary-blue: #0B2545;
            --accent-blue: #1D4ED8;
            --bg-gray: #F3F4F6;
            --text-dark: #111827;
            --text-muted: #6B7280;
            --border-color: #E5E7EB;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-gray);
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Shared desktop identity row and role navigation */
        .top-navbar {
            background-color: var(--primary-blue);
            color: white;
            display: flex;
            flex-direction: column;
            gap: 7px;
            align-items: stretch;
            padding: 9px 36px 11px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 50;
        }

        .top-navbar-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
            align-items: center;
            min-height: 42px;
        }

        .nav-identity-left {
            display: flex;
            align-items: center;
            justify-self: start;
            min-width: 0;
        }

        .nav-language {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
            gap: 8px;
        }

        .language-switcher {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
            gap: 8px;
            white-space: nowrap;
        }

        .language-switcher a {
            color: rgba(255, 255, 255, 0.6);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
        }

        .language-switcher a[aria-current="page"] {
            color: white;
        }

        .language-switcher span {
            color: rgba(255, 255, 255, 0.3);
        }

        .desktop-navigation-row {
            display: flex;
            align-items: center;
            min-width: 0;
            min-height: 42px;
        }

        .nav-tabs {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            width: 100%;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .nav-tabs::-webkit-scrollbar {
            display: none;
        }

        .nav-tab {
            flex: 0 0 auto;
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 10px;
            border-radius: 6px;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .nav-tab:hover,
        .nav-tab.active {
            background-color: var(--accent-blue);
            color: white;
        }

        .nav-center {
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
            justify-self: center;
            white-space: nowrap;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 0 0 auto;
            justify-content: flex-end;
            justify-self: end;
        }

        .nav-mobile-controls {
            display: none;
        }

        .nav-notification-link {
            position: relative;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border-radius: 7px;
            color: white;
            text-decoration: none;
        }

        .nav-notification-link:hover,
        .nav-notification-link.active {
            background: var(--accent-blue);
        }

        .nav-notification-link svg {
            width: 19px;
            height: 19px;
        }

        .notification-badge {
            position: absolute;
            top: -4px;
            right: -5px;
            display: grid;
            place-items: center;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border: 2px solid var(--primary-blue);
            border-radius: 999px;
            background: #DC2626;
            color: white;
            font-size: 10px;
            font-weight: 800;
            line-height: 1;
        }

        .mobile-menu-button,
        .mobile-menu-close {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 7px;
            background: transparent;
            color: white;
            cursor: pointer;
            font: inherit;
        }

        .mobile-menu-button {
            min-width: 42px;
            min-height: 40px;
            font-size: 22px;
        }

        .mobile-navigation {
            position: fixed;
            inset: 0;
            width: min(440px, calc(100vw - 28px));
            max-width: calc(100vw - 28px);
            max-height: min(78dvh, 680px);
            margin: auto;
            padding: 0;
            overflow: visible;
            border: 0;
            border-radius: 14px;
            background: transparent;
            color: var(--text-dark);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }

        .mobile-navigation::backdrop {
            background: rgba(15, 23, 42, 0.58);
        }

        .mobile-menu-card {
            max-height: min(78dvh, 680px);
            overflow-y: auto;
            padding: 18px;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            background: white;
        }

        .mobile-menu-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            color: var(--primary-blue);
            font-size: 16px;
            font-weight: 700;
        }

        .mobile-menu-close {
            width: 38px;
            height: 38px;
            border-color: var(--border-color);
            color: var(--text-dark);
            font-size: 22px;
        }

        .mobile-menu-links {
            display: grid;
            gap: 6px;
        }

        .mobile-menu-link {
            display: flex;
            align-items: center;
            gap: 11px;
            min-height: 44px;
            padding: 9px 11px;
            border-radius: 8px;
            color: var(--text-dark);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .mobile-menu-link:hover,
        .mobile-menu-link.active {
            background: #EEF4FF;
            color: var(--accent-blue);
        }

        .mobile-menu-icon {
            width: 22px;
            text-align: center;
            font-size: 18px;
        }

        .mobile-menu-section {
            margin-top: 16px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }

        .mobile-menu-section-title {
            margin-bottom: 9px;
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .mobile-language {
            min-height: 42px;
            padding: 0 10px;
            color: var(--primary-blue);
        }

        .mobile-language .language-switcher a {
            font-size: 14px !important;
        }

        .mobile-menu-logout {
            width: 100%;
            min-height: 42px;
            margin-top: 8px;
            border: 0;
            border-radius: 8px;
            background: #DC2626;
            color: white;
            cursor: pointer;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
        }

        .user-role {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            font-weight: 600;
        }

        .btn-logout {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: #DC2626;
            border: 1px solid #B91C1C;
            color: white;
            padding: 6px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-logout:hover {
            background: #B91C1C;
        }

        /* Main Content Area */
        .main-content {
            flex-grow: 1;
            padding: 24px;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            padding-bottom: 24px;
        }

        /* Mobile Bottom Navigation */
        .bottom-nav {
            display: none;
        }

        .site-dialog {
            position: fixed;
            inset: 0;
            margin: auto;
            width: min(440px, calc(100vw - 32px));
            max-width: calc(100vw - 32px);
            padding: 0;
            border: 0;
            border-radius: 12px;
            background: transparent;
            color: var(--text-dark);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }

        .site-dialog::backdrop {
            background: rgba(15, 23, 42, 0.62);
        }

        .site-dialog-card {
            padding: 24px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            background: white;
        }

        .site-dialog-title {
            margin-bottom: 10px;
            color: var(--primary-blue);
            font-size: 18px;
            font-weight: 700;
        }

        .site-dialog-message {
            color: #4B5563;
            font-size: 14px;
            line-height: 1.55;
            white-space: pre-wrap;
        }

        .site-dialog-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 24px;
        }

        .site-dialog-button {
            min-height: 40px;
            padding: 8px 16px;
            border: 1px solid transparent;
            border-radius: 6px;
            cursor: pointer;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
        }

        .site-dialog-button:focus-visible {
            outline: 3px solid rgba(29, 78, 216, 0.35);
            outline-offset: 2px;
        }

        .site-dialog-cancel {
            border-color: #D1D5DB;
            background: #F9FAFB;
            color: #374151;
        }

        .site-dialog-confirm {
            background: var(--accent-blue);
            color: white;
        }

        .site-dialog-confirm.is-danger {
            background: #DC2626;
        }

        /* Hidden by default on desktop */

        /* =========================================
           MOBILE RESPONSIVENESS
        ========================================= */
        @media (max-width: 768px) {
            .desktop-navigation-row,
            .nav-language {
                display: none;
            }

            .user-role {
                display: none;
            }

            .top-navbar {
                gap: 0;
                padding: 7px 12px;
            }

            .top-navbar-main {
                grid-template-columns: 42px minmax(0, 1fr) 42px;
                min-height: 42px;
            }

            .nav-center {
                font-size: 18px;
                letter-spacing: 0.7px;
                justify-self: center;
            }

            .nav-mobile-controls {
                display: flex;
                align-items: center;
            }

            .nav-right {
                gap: 0;
            }

            .nav-right > form {
                display: none;
            }

            .nav-notification-link {
                display: grid;
                place-items: center;
                width: 42px;
                height: 40px;
                border-radius: 7px;
            }

            .bottom-nav {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                background: white;
                border-top: 1px solid var(--border-color);
                padding: 7px 8px calc(7px + env(safe-area-inset-bottom));
                z-index: 100;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
            }

            .bnav-item {
                min-width: 0;
                min-height: 48px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                border: 0;
                border-radius: 9px;
                background: transparent;
                text-decoration: none;
                color: var(--text-muted);
                font: inherit;
                font-size: 10px;
                font-weight: 600;
                gap: 4px;
                cursor: pointer;
            }

            .bnav-item.active,
            .bnav-item:focus-visible {
                color: var(--accent-blue);
                background: #EEF4FF;
            }

            .bnav-icon {
                font-size: 19px;
                line-height: 1;
            }

            .bnav-item-primary {
                color: white;
                background: var(--accent-blue);
            }

            .bnav-item-primary.active,
            .bnav-item-primary:focus-visible {
                color: white;
                background: #1E40AF;
            }

            .main-content {
                padding: 18px 14px calc(86px + env(safe-area-inset-bottom));
            }
        }

        @media (min-width: 769px) and (max-width: 1100px) {
            .nav-tabs {
                gap: 2px;
            }

            .nav-tab {
                padding: 7px 6px;
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

    @auth
        @php
            $roleId = (int) Auth::user()->role_id;

            $roleLabels = [
                1 => __('CITIZEN'),
                2 => __('RESPONDER'),
                3 => __('ADMIN'),
                4 => __('SUPERADMIN'),
                5 => __('TEAM LEADER'),
            ];

            $dashboardUrl = match ($roleId) {
                1 => route('citizen.dashboard'),
                2 => route('responder.dashboard'),
                3 => route('admin.dashboard'),
                4 => route('superadmin.dashboard'),
                5 => route('teamleader.dashboard'),
            };

            $dashboardRoute = match ($roleId) {
                1 => 'citizen.dashboard',
                2 => 'responder.dashboard',
                3 => 'admin.dashboard',
                4 => 'superadmin.dashboard',
                5 => 'teamleader.dashboard',
            };

            $desktopNavigationItems = match ($roleId) {
                1 => [
                    ['url' => $dashboardUrl, 'label' => __('Dashboard'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('report.create'), 'label' => __('Report a Hazard'), 'icon' => '➕', 'active' => 'report.create'],
                    ['url' => route('incidents.index'), 'label' => __('Community Reports'), 'icon' => '📋', 'active' => 'incidents.*'],
                    ['url' => route('advisories.index'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'advisories.index'],
                    ['url' => route('map'), 'label' => __('Hazard Map'), 'icon' => '🗺️', 'active' => 'map'],
                    ['url' => route('evacuation.index'), 'label' => __('Evacuation Centers'), 'icon' => '🛡️', 'active' => 'evacuation.index'],
                ],
                2 => [
                    ['url' => $dashboardUrl, 'label' => __('Dashboard'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('responder.assigned-incidents'), 'label' => __('Assigned Incidents'), 'icon' => '📋', 'active' => 'responder.assigned-incidents'],
                    ['url' => route('map'), 'label' => __('Incident Map'), 'icon' => '🗺️', 'active' => 'map'],
                    ['url' => route('responder.field-reports'), 'label' => __('Field Reports'), 'icon' => '📝', 'active' => 'responder.field-reports'],
                    ['url' => route('responder.history'), 'label' => __('History'), 'icon' => '🕘', 'active' => 'responder.history*'],
                ],
                3 => [
                    ['url' => $dashboardUrl, 'label' => __('Dashboard'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('admin.action-center'), 'label' => __('Action Center'), 'icon' => '⚡', 'active' => 'admin.action-center'],
                    ['url' => route('admin.advisories'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'admin.advisories*'],
                    ['url' => route('review.index'), 'label' => __('Report Management'), 'icon' => '📋', 'active' => 'review.*'],
                    ['url' => route('admin.evacuation'), 'label' => __('Evacuation Management'), 'icon' => '🛡️', 'active' => 'admin.evacuation*'],
                    ['url' => route('admin.analytics'), 'label' => __('Analytics'), 'icon' => '📊', 'active' => 'admin.analytics'],
                ],
                4 => [
                    ['url' => $dashboardUrl, 'label' => __('Dashboard'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('superadmin.users'), 'label' => __('User Management'), 'icon' => '👤', 'active' => 'superadmin.users'],
                    ['url' => route('superadmin.residents'), 'label' => __('Resident List'), 'icon' => '🏘️', 'active' => 'superadmin.residents'],
                    ['url' => route('superadmin.teams'), 'label' => __('Teams'), 'icon' => '👥', 'active' => 'superadmin.teams*'],
                    ['url' => route('superadmin.audit'), 'label' => __('Audit Logs'), 'icon' => '🧾', 'active' => 'superadmin.audit'],
                ],
                5 => [
                    ['url' => $dashboardUrl, 'label' => __('Dashboard'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('teamleader.team'), 'label' => __('Team'), 'icon' => '👥', 'active' => 'teamleader.team'],
                    ['url' => route('teamleader.assigned-incidents'), 'label' => __('Assigned Incidents'), 'icon' => '📋', 'active' => 'teamleader.assigned-incidents'],
                    ['url' => route('teamleader.operational-map'), 'label' => __('Operational Map'), 'icon' => '🗺️', 'active' => 'teamleader.operational-map'],
                    ['url' => route('teamleader.advisories'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'teamleader.advisories'],
                ],
            };

            $mobilePrimaryNavigationItems = match ($roleId) {
                1 => [
                    ['url' => $dashboardUrl, 'label' => __('Home'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('report.create'), 'label' => __('Report'), 'icon' => '➕', 'active' => 'report.create', 'prominent' => true],
                    ['url' => route('advisories.index'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'advisories.index'],
                ],
                2 => [
                    ['url' => $dashboardUrl, 'label' => __('Home'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('responder.assigned-incidents'), 'label' => __('Assignments'), 'icon' => '📋', 'active' => 'responder.assigned-incidents'],
                    ['url' => route('map'), 'label' => __('Incident Map'), 'icon' => '🗺️', 'active' => 'map'],
                ],
                3 => [
                    ['url' => $dashboardUrl, 'label' => __('Home'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('admin.action-center'), 'label' => __('Action Center'), 'icon' => '⚡', 'active' => 'admin.action-center'],
                    ['url' => route('review.index'), 'label' => __('Reports'), 'icon' => '📋', 'active' => 'review.*'],
                ],
                4 => [
                    ['url' => $dashboardUrl, 'label' => __('Home'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('superadmin.users'), 'label' => __('Users'), 'icon' => '👤', 'active' => 'superadmin.users'],
                    ['url' => route('superadmin.teams'), 'label' => __('Teams'), 'icon' => '👥', 'active' => 'superadmin.teams*'],
                ],
                5 => [
                    ['url' => $dashboardUrl, 'label' => __('Home'), 'icon' => '🏠', 'active' => $dashboardRoute],
                    ['url' => route('teamleader.team'), 'label' => __('Team'), 'icon' => '👥', 'active' => 'teamleader.team'],
                    ['url' => route('teamleader.assigned-incidents'), 'label' => __('Assignments'), 'icon' => '📋', 'active' => 'teamleader.assigned-incidents'],
                ],
            };

            $mobileMenuNavigationItems = match ($roleId) {
                1 => [
                    ['url' => route('incidents.index'), 'label' => __('Community Reports'), 'icon' => '📋', 'active' => 'incidents.*'],
                    ['url' => route('map'), 'label' => __('Hazard Map'), 'icon' => '🗺️', 'active' => 'map'],
                    ['url' => route('evacuation.index'), 'label' => __('Evacuation Centers'), 'icon' => '🛡️', 'active' => 'evacuation.index'],
                ],
                2 => [
                    ['url' => route('responder.field-reports'), 'label' => __('Field Reports'), 'icon' => '📝', 'active' => 'responder.field-reports'],
                    ['url' => route('responder.history'), 'label' => __('History'), 'icon' => '🕘', 'active' => 'responder.history*'],
                    ['url' => route('responder.advisories'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'responder.advisories'],
                ],
                3 => [
                    ['url' => route('admin.advisories'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'admin.advisories*'],
                    ['url' => route('admin.evacuation'), 'label' => __('Evacuation Management'), 'icon' => '🛡️', 'active' => 'admin.evacuation*'],
                    ['url' => route('admin.analytics'), 'label' => __('Analytics'), 'icon' => '📊', 'active' => 'admin.analytics'],
                ],
                4 => [
                    ['url' => route('superadmin.residents'), 'label' => __('Resident List'), 'icon' => '🏘️', 'active' => 'superadmin.residents'],
                    ['url' => route('superadmin.audit'), 'label' => __('Audit Logs'), 'icon' => '🧾', 'active' => 'superadmin.audit'],
                ],
                5 => [
                    ['url' => route('teamleader.operational-map'), 'label' => __('Operational Map'), 'icon' => '🗺️', 'active' => 'teamleader.operational-map'],
                    ['url' => route('teamleader.advisories'), 'label' => __('Advisories'), 'icon' => '🔔', 'active' => 'teamleader.advisories'],
                ],
            };

            $hasActiveMobilePrimaryItem = collect($mobilePrimaryNavigationItems)->contains(
                fn (array $item): bool => empty($item['hash']) && request()->routeIs($item['active']),
            );
        @endphp
    @endauth

    <header class="top-navbar">
        <div class="top-navbar-main">
            <div class="nav-identity-left">
                <div class="nav-language">
                    @include('components.language-switcher')
                </div>

                @auth
                    <div class="nav-mobile-controls">
                        <button class="mobile-menu-button" type="button" aria-label="{{ __('Open navigation menu') }}"
                            aria-haspopup="dialog" aria-controls="mobile-navigation" aria-expanded="false"
                            data-mobile-menu-open>☰</button>
                    </div>
                @endauth
            </div>

            <div class="nav-center">ALERTA</div>

            <div class="nav-right">
                @auth
                    <span class="user-role">{{ $roleLabels[$roleId] }}</span>
                    <a href="{{ route('notifications.index') }}"
                        class="nav-notification-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
                        aria-label="{{ $unreadReportAdvisoryCount > 0 ? __('Notifications, :count unread', ['count' => $unreadReportAdvisoryCount]) : __('Notifications') }}"
                        title="{{ $unreadReportAdvisoryCount > 0 ? __('Notifications, :count unread', ['count' => $unreadReportAdvisoryCount]) : __('Notifications') }}"
                        @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                            <path d="M10 21h4"></path>
                        </svg>
                        @if ($unreadReportAdvisoryCount > 0)
                            <span class="notification-badge" aria-hidden="true">{{ $unreadReportAdvisoryCount }}</span>
                        @endif
                    </a>
                    <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn-logout">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 17l5-5-5-5"></path>
                                <path d="M15 12H3"></path>
                                <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path>
                            </svg>
                            {{ __('Logout') }}
                        </button>
                    </form>
                @endauth
            </div>
        </div>

        @auth
            <nav class="desktop-navigation-row nav-tabs" aria-label="{{ __('Main navigation') }}">
                @foreach ($desktopNavigationItems as $item)
                    @php($isActive = empty($item['hash']) && request()->routeIs($item['active']))
                    <a href="{{ $item['url'] }}" class="nav-tab {{ $isActive ? 'active' : '' }}"
                        @if (isset($item['hash'])) data-nav-hash="{{ $item['hash'] }}" @endif
                        @if ($isActive) aria-current="page" @endif>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        @endauth
    </header>

    <!-- Main Content Area -->
    <main class="main-content">
        @yield('content')
    </main>

    @auth
        <nav class="bottom-nav" aria-label="{{ __('Mobile navigation') }}">
            @foreach ($mobilePrimaryNavigationItems as $item)
                @php($isActive = empty($item['hash']) && request()->routeIs($item['active']))
                <a href="{{ $item['url'] }}"
                    class="bnav-item {{ !empty($item['prominent']) ? 'bnav-item-primary' : '' }} {{ $isActive ? 'active' : '' }}"
                    @if (isset($item['hash'])) data-nav-hash="{{ $item['hash'] }}" @endif
                    @if ($isActive) aria-current="page" @endif>
                    <span class="bnav-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
            <button type="button" class="bnav-item {{ !$hasActiveMobilePrimaryItem ? 'active' : '' }}"
                aria-haspopup="dialog" aria-controls="mobile-navigation" aria-expanded="false" data-mobile-menu-open>
                <span class="bnav-icon" aria-hidden="true">☰</span>
                <span>{{ __('Menu') }}</span>
            </button>
        </nav>

        <dialog id="mobile-navigation" class="mobile-navigation" aria-labelledby="mobile-navigation-title">
            <div class="mobile-menu-card">
                <div class="mobile-menu-heading">
                    <span id="mobile-navigation-title">{{ $roleLabels[$roleId] }} · {{ __('Menu') }}</span>
                    <button class="mobile-menu-close" type="button" aria-label="{{ __('Close menu') }}"
                        data-mobile-menu-close>×</button>
                </div>

                <nav class="mobile-menu-links" aria-label="{{ __('More navigation') }}">
                    @foreach ($mobileMenuNavigationItems as $item)
                        @php($isActive = empty($item['hash']) && request()->routeIs($item['active']))
                        <a href="{{ $item['url'] }}" class="mobile-menu-link {{ $isActive ? 'active' : '' }}"
                            @if (isset($item['hash'])) data-nav-hash="{{ $item['hash'] }}" @endif
                            @if ($isActive) aria-current="page" @endif>
                            <span class="mobile-menu-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('notifications.index') }}"
                        class="mobile-menu-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}"
                        @if (request()->routeIs('notifications.*')) aria-current="page" @endif>
                        <span class="mobile-menu-icon" aria-hidden="true">🔔</span>
                        <span>{{ __('Notifications') }}</span>
                    </a>
                </nav>

                <div class="mobile-menu-section">
                    <div class="mobile-menu-section-title">{{ __('Language') }}</div>
                    <div class="mobile-language">@include('components.language-switcher')</div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="mobile-menu-logout">{{ __('Logout') }}</button>
                    </form>
                </div>
            </div>
        </dialog>
    @endauth

    <dialog id="site-dialog" class="site-dialog" aria-labelledby="site-dialog-title"
        aria-describedby="site-dialog-message">
        <div class="site-dialog-card">
            <h2 id="site-dialog-title" class="site-dialog-title">{{ __('Confirm action') }}</h2>
            <p id="site-dialog-message" class="site-dialog-message"></p>
            <div class="site-dialog-actions">
                <button type="button" class="site-dialog-button site-dialog-cancel"
                    data-site-dialog-cancel>{{ __('Cancel') }}</button>
                <button type="button" class="site-dialog-button site-dialog-confirm"
                    data-site-dialog-confirm>{{ __('Continue') }}</button>
            </div>
        </div>
    </dialog>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/calapan-boundary.js') }}"></script>
    <script src="{{ asset('js/site-dialog.js') }}"></script>
    @auth
        <script>
            (function () {
                const navigationDialog = document.getElementById('mobile-navigation');
                const menuButtons = document.querySelectorAll('[data-mobile-menu-open]');
                const closeButton = document.querySelector('[data-mobile-menu-close]');

                menuButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        if (!navigationDialog.open) {
                            navigationDialog.showModal();
                        }
                    });
                });

                closeButton.addEventListener('click', function () {
                    navigationDialog.close();
                });

                navigationDialog.addEventListener('click', function (event) {
                    if (event.target === navigationDialog) {
                        navigationDialog.close();
                    }
                });

                navigationDialog.querySelectorAll('a').forEach(function (link) {
                    link.addEventListener('click', function () {
                        navigationDialog.close();
                    });
                });

                navigationDialog.addEventListener('close', function () {
                    menuButtons.forEach(function (button) {
                        button.setAttribute('aria-expanded', 'false');
                    });
                });

                menuButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        menuButtons.forEach(function (menuButton) {
                            menuButton.setAttribute('aria-expanded', 'true');
                        });
                    });
                });

                function syncAnchorNavigation() {
                    if (!window.location.hash) {
                        return;
                    }

                    document.querySelectorAll('.nav-tabs, .bottom-nav').forEach(function (navigation) {
                        const anchorLink = Array.from(navigation.querySelectorAll('a[data-nav-hash]'))
                            .find(function (link) {
                                const target = new URL(link.href, window.location.href);
                                return target.pathname === window.location.pathname
                                    && target.hash === window.location.hash;
                            });

                        if (!anchorLink) {
                            return;
                        }

                        navigation.querySelectorAll('.nav-tab.active, .bnav-item.active').forEach(function (link) {
                            link.classList.remove('active');
                            link.removeAttribute('aria-current');
                        });

                        anchorLink.classList.add('active');
                        anchorLink.setAttribute('aria-current', 'page');
                    });
                }

                window.addEventListener('hashchange', syncAnchorNavigation);
                syncAnchorNavigation();
            })();
        </script>
    @endauth
    @stack('scripts')
</body>

</html>