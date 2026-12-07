<!DOCTYPE html>
<html lang="en" id="html-root">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>EduPlay - Math Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --body-bg: #0a0b1e;
            --body-bg2: #0d0f2e;
            --card-bg: rgba(255,255,255,.04);
            --card-border: rgba(255,255,255,.08);
            --card-border2: rgba(255,255,255,.05);
            --text-main: #e2e8f0;
            --text-muted: rgba(255,255,255,.45);
            --input-bg: rgba(255,255,255,.06);
            --input-border: rgba(255,255,255,.12);
            --input-color: #fff;
            --section-head-bg: linear-gradient(135deg,#0d0f2e,#1a0e4a);
            --section-head-border: rgba(99,102,241,.2);
            /* Notification dropdown colors */
            --surface: #0f1428;
            --surface-hover: rgba(99,102,241,.08);
            --border: rgba(255,255,255,.12);
            --border-light: rgba(255,255,255,.08);
            --ink: #e2e8f0;
            --ink-muted: rgba(255,255,255,.55);
            --accent: #6366f1;
            --danger: #ef4444;
        }
        [data-bs-theme="light"] {
            --body-bg: #f0f2f8;
            --body-bg2: #e8eaf6;
            --card-bg: rgba(255,255,255,.92);
            --card-border: rgba(99,102,241,.18);
            --card-border2: rgba(99,102,241,.1);
            --text-main: #1e1b4b;
            --text-muted: rgba(30,27,75,.55);
            --input-bg: #fff;
            --input-border: rgba(99,102,241,.28);
            --input-color: #1e1b4b;
            --section-head-bg: linear-gradient(135deg,#e0e7ff,#c7d2fe);
            --section-head-border: rgba(99,102,241,.2);
            /* Notification dropdown colors - light mode */
            --surface: #ffffff;
            --surface-hover: #f8fafc;
            --border: #e2e8f0;
            --border-light: #f1f5f9;
            --ink: #1e293b;
            --ink-muted: #64748b;
            --accent: #6366f1;
            --danger: #dc2626;
        }
        body { font-family: 'Inter', sans-serif; background: var(--body-bg) !important; color: var(--text-main); transition: background .3s, color .3s; }

        /* ── Navbar ── */
        .app-nav {
            background: rgba(10,11,30,.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(99,102,241,.2);
            padding: 0;
            position: sticky; top: 0; z-index: 1000;
        }
        .app-nav .nav-inner {
            display: flex; align-items: center; justify-content: space-between;
            height: 58px; padding: 0 24px;
        }

        /* Brand */
        .nav-brand {
            font-size: 1.3rem; font-weight: 900; text-decoration: none;
            background: linear-gradient(135deg, #a78bfa, #60a5fa);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text; letter-spacing: -.3px;
            display: flex; align-items: center; gap: 8px;
        }
        .nav-brand img {
            height: 70px;
            width: auto;
        }

        /* Right side */
        .nav-right { display: flex; align-items: center; gap: 10px; }

        /* Theme toggle */
        .theme-btn {
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 10px; padding: 7px 12px;
            color: rgba(255,255,255,.5); font-size: .78rem;
            cursor: pointer; transition: all .2s;
            display: flex; align-items: center; gap: 6px;
        }
        .theme-btn:hover {
            background: rgba(99,102,241,.2);
            border-color: rgba(99,102,241,.4);
            color: #a5b4fc;
        }

        /* User pill */
        .user-pill {
            display: flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 10px; padding: 5px 10px;
        }
        .user-avatar {
            width: 26px; height: 26px; border-radius: 7px;
            background: linear-gradient(135deg, #7c3aed, #3b82f6);
            display: flex; align-items: center; justify-content: center;
            font-size: .7rem; font-weight: 800; color: #fff; flex-shrink: 0;
        }
        .user-name {
            font-size: .75rem; font-weight: 600;
            color: rgba(255,255,255,.65); max-width: 120px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        /* Logout button */
        .logout-btn {
            display: flex; align-items: center; gap: 6px;
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.25);
            border-radius: 10px; padding: 7px 14px;
            color: #fca5a5; font-size: .78rem; font-weight: 600;
            text-decoration: none; transition: all .2s; cursor: pointer;
        }
        .logout-btn:hover {
            background: rgba(239,68,68,.22);
            border-color: rgba(239,68,68,.45);
            color: #fca5a5; transform: translateY(-1px);
        }
        .logout-btn i { font-size: .85rem; }

        /* Notification bell */
        .notif-bell {
            position: relative;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 10px;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,.65);
            cursor: pointer;
            transition: all .2s;
            text-decoration: none;
        }
        .notif-bell:hover {
            background: rgba(99,102,241,.2);
            border-color: rgba(99,102,241,.4);
            color: #a5b4fc;
            transform: scale(1.05);
        }
        .notif-bell i {
            font-size: 1.1rem;
        }
        .notif-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: #fff;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(239,68,68,.4);
            animation: pulse 2s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        [data-bs-theme="light"] .notif-bell {
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #64748b;
        }
        [data-bs-theme="light"] .notif-bell:hover {
            background: #ede9fe;
            border-color: #a78bfa;
            color: #7c3aed;
        }

        /* Notification Dropdown */
        .dropdown-menu {
            background: #0a1628;
            border-color: #1a4d5c;
        }
        
        /* Active page state for notification bell */
        .notif-bell.active-page {
            opacity: 0.6;
            cursor: not-allowed;
            pointer-events: none;
            background: rgba(0, 229, 255, 0.15);
            border-color: rgba(0, 229, 255, 0.3);
        }
        
        .notif-bell.active-page:hover {
            transform: none;
            background: rgba(0, 229, 255, 0.15);
        }
        
        /* Desktop/Mobile notification bell toggle */
        .notif-bell-mobile {
            display: none;
        }
        
        .notif-bell-desktop {
            display: flex;
        }
        
        @media (max-width: 576px) {
            .notif-bell-mobile {
                display: flex;
                align-items: center;
                justify-content: center;
                text-decoration: none;
            }
            
            .notif-bell-desktop {
                display: none;
            }
            
            /* Hide dropdown on mobile since we're using direct link */
            .notif-dropdown-responsive {
                display: none !important;
            }
        }
        
        /* Dropdown parent positioning */
        .dropdown {
            position: relative;
        }
        
        /* Override Bootstrap dropdown positioning */
        .dropdown-menu.dropdown-menu-end.notif-dropdown-responsive,
        #notificationDropdownMenu.notif-dropdown-responsive {
            right: 0 !important;
            left: auto !important;
            transform: none !important;
            inset: auto !important;
        }
        
        /* Professional Notification Dropdown - Teachers & Admins (Default: Dark Mode) */
        .notif-dropdown-responsive,
        #notificationDropdownMenu {
            width: 400px;
            max-height: 520px;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.1);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5), 
                        0 2px 8px rgba(0, 0, 0, 0.3);
            padding: 0;
            display: none;
            background: #1e293b;
            flex-direction: column;
            position: absolute !important;
            right: 0 !important;
            left: auto !important;
            top: calc(100% + 8px) !important;
            margin: 0 !important;
            transform: translateX(0) !important;
            z-index: 1000;
        }
        
        /* Light mode override */
        [data-bs-theme="light"] .notif-dropdown-responsive,
        [data-bs-theme="light"] #notificationDropdownMenu {
            background: #ffffff;
            border-color: rgba(99, 102, 241, 0.15);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15), 
                        0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        /* Remove decorative arrow */
        .notif-dropdown-responsive::before {
            display: none;
        }
        
        .notif-dropdown-header {
            padding: 16px 20px !important;
            border-bottom: 1px solid rgba(51, 65, 85, 1) !important;
            background: #0f172a !important;
            flex-shrink: 0;
            position: relative;
        }
        
        [data-bs-theme="light"] .notif-dropdown-header {
            background: #f8fafc !important;
            border-bottom-color: rgba(226, 232, 240, 1) !important;
        }
        
        .notif-dropdown-header::after {
            display: none;
        }
        
        .notif-dropdown-title {
            color: #f1f5f9 !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            letter-spacing: -0.01em;
        }
        
        [data-bs-theme="light"] .notif-dropdown-title {
            color: #0f172a !important;
        }
        
        .notif-dropdown-title i {
            color: #818cf8 !important;
            font-size: 16px;
        }
        
        [data-bs-theme="light"] .notif-dropdown-title i {
            color: #6366f1 !important;
        }
        
        .notif-view-all-btn {
            background: #6366f1 !important;
            color: #ffffff !important;
            border: none !important;
            padding: 6px 14px !important;
            border-radius: 8px !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            box-shadow: 0 1px 3px rgba(99, 102, 241, 0.3) !important;
            transition: all 0.2s ease !important;
            position: relative;
            overflow: hidden;
        }
        
        .notif-view-all-btn::before {
            display: none;
        }
        
        .notif-view-all-btn:hover {
            background: #4f46e5 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4) !important;
            color: #ffffff !important;
        }
        
        .notif-view-all-btn:active {
            transform: translateY(0);
        }
        
        .notif-dropdown-body {
            flex: 1;
            overflow-y: auto;
            background: #1e293b !important;
            min-height: 0;
            padding: 4px 0;
        }
        
        [data-bs-theme="light"] .notif-dropdown-body {
            background: #ffffff !important;
        }
        
        /* Professional scrollbar (Dark mode) */
        .notif-dropdown-body::-webkit-scrollbar {
            width: 6px;
        }
        
        .notif-dropdown-body::-webkit-scrollbar-track {
            background: rgba(51, 65, 85, 0.5);
            border-radius: 10px;
            margin: 4px 0;
        }
        
        [data-bs-theme="light"] .notif-dropdown-body::-webkit-scrollbar-track {
            background: rgba(226, 232, 240, 0.5);
        }
        
        .notif-dropdown-body::-webkit-scrollbar-thumb {
            background: #475569;
            border-radius: 10px;
            transition: background 0.3s;
        }
        
        [data-bs-theme="light"] .notif-dropdown-body::-webkit-scrollbar-thumb {
            background: #cbd5e1;
        }
        
        .notif-dropdown-body::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }
        
        [data-bs-theme="light"] .notif-dropdown-body::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        .notif-dropdown-footer {
            padding: 12px 20px !important;
            border-top: 1px solid rgba(51, 65, 85, 1) !important;
            background: #0f172a !important;
            text-align: center;
            flex-shrink: 0;
        }
        
        [data-bs-theme="light"] .notif-dropdown-footer {
            background: #f8fafc !important;
            border-top-color: rgba(226, 232, 240, 1) !important;
        }
        
        .notif-mark-read-btn {
            background: #334155 !important;
            border: 1px solid #475569 !important;
            color: #cbd5e1 !important;
            padding: 8px 16px !important;
            border-radius: 8px !important;
            font-size: 13px !important;
            font-weight: 500 !important;
            transition: all 0.2s ease;
            position: relative;
            overflow: visible;
        }
        
        [data-bs-theme="light"] .notif-mark-read-btn {
            background: #ffffff !important;
            border-color: #e2e8f0 !important;
            color: #475569 !important;
        }
        
        .notif-mark-read-btn::before {
            display: none;
        }
        
        .notif-mark-read-btn:hover {
            background: #475569 !important;
            border-color: #64748b !important;
            color: #f1f5f9 !important;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3) !important;
        }
        
        [data-bs-theme="light"] .notif-mark-read-btn:hover {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
            color: #1e293b !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
        }
        
        .notif-mark-read-btn:active {
            transform: translateY(0);
        }
        
        .notif-mark-read-btn i {
            position: relative;
            z-index: 1;
            color: inherit !important;
            margin-right: 6px;
        }
        
        .notif-mark-read-btn span {
            position: relative;
            z-index: 1;
            color: inherit !important;
        }
        
        
        @keyframes notifSlideUp {
            from {
                opacity: 0;
                transform: translateY(100%);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Student-specific playful theme override */
        body.student-view .notif-dropdown-responsive,
        body.student-view #notificationDropdownMenu {
            border-radius: 20px;
            border-color: rgba(0, 229, 255, 0.2);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6), 
                        0 0 40px rgba(0, 229, 255, 0.1);
            background: linear-gradient(145deg, #0a1628 0%, #0d1d2e 100%) !important;
        }
        
        body.student-view .notif-dropdown-header {
            background: linear-gradient(135deg, #0d2838 0%, #1a1f3a 100%) !important;
            border-bottom-color: rgba(0, 229, 255, 0.15) !important;
        }
        
        body.student-view .notif-dropdown-title {
            color: #ffffff !important;
            font-weight: 700 !important;
        }
        
        body.student-view .notif-dropdown-title i {
            color: #00E5FF !important;
        }
        
        body.student-view .notif-view-all-btn {
            background: linear-gradient(135deg, #00E5FF 0%, #00a8cc 100%) !important;
            box-shadow: 0 4px 12px rgba(0, 229, 255, 0.3) !important;
        }
        
        body.student-view .notif-dropdown-body {
            background: #0a1628 !important;
        }
        
        body.student-view .notif-dropdown-footer {
            background: linear-gradient(135deg, #0d1d2e 0%, #0a1628 100%) !important;
            border-top-color: rgba(0, 229, 255, 0.15) !important;
        }
        
        body.student-view .notif-mark-read-btn {
            background: rgba(0, 229, 255, 0.1) !important;
            border-color: rgba(0, 229, 255, 0.3) !important;
            color: #00E5FF !important;
        }
        
        body.student-view .notif-mark-read-btn:hover {
            background: rgba(0, 229, 255, 0.2) !important;
            border-color: rgba(0, 229, 255, 0.5) !important;
        }
        
        .notif-item.unread {
            background: linear-gradient(135deg, #0d2f3f, #1a2545);
            border-left: 3px solid #00E5FF;
        }
        .notif-item {
            border-left: 3px solid transparent;
            background: #0d1d2e;
        }

        /* Light mode overrides */
        [data-bs-theme="light"] .app-nav {
            background: rgba(255,255,255,.97);
            border-bottom-color: rgba(99,102,241,.15);
        }
        [data-bs-theme="light"] .theme-btn   { color: #64748b; background: #f1f5f9; border-color: #e2e8f0; }
        [data-bs-theme="light"] .theme-btn:hover { background: #ede9fe; border-color: #a78bfa; color: #7c3aed; }
        [data-bs-theme="light"] .user-pill   { background: #f8fafc; border-color: #e2e8f0; }
        [data-bs-theme="light"] .user-name   { color: #374151; }
        [data-bs-theme="light"] .logout-btn  { background: #fff1f2; border-color: #fecaca; color: #dc2626; }
        [data-bs-theme="light"] .logout-btn:hover { background: #fee2e2; }

        /* Main */
        main { min-height: calc(100vh - 58px); }
        main.full-height { min-height: 100vh; height: 100vh; display: flex; flex-direction: column; }
        main.full-height > .px-0 { flex: 1; display: flex; flex-direction: column; height: 100%; }
        main.full-height > .px-0 > * { flex: 1; }

        /* Flash alerts */
        .flash-alert {
            border-radius: 12px; padding: 12px 18px;
            font-size: .85rem; font-weight: 500; margin-bottom: 16px;
            display: flex; align-items: center; gap: 10px;
        }

        /* ── Standardized In-Game Navigation Buttons (Geometry Grid Format) ── */
        .eduplay-game-nav {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .eduplay-nav-btn {
            width: 40px;
            height: 40px;
            min-width: 40px;
            min-height: 40px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            line-height: 1;
            border: 2px solid;
            cursor: pointer;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none !important;
            box-sizing: border-box;
            user-select: none;
            padding: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            flex-shrink: 0;
            position: relative;
        }
        .eduplay-nav-btn span {
            display: none; /* Clean circular icon format for in-game headers & toolbars */
        }
        .eduplay-nav-btn i {
            font-size: 1.05rem;
            line-height: 1;
            transition: transform 0.2s ease;
        }
        .eduplay-nav-btn:hover {
            transform: scale(1.1);
        }
        .eduplay-nav-btn:active {
            transform: scale(0.96);
        }
        .eduplay-btn-map {
            background: rgba(56, 189, 248, 0.15);
            border-color: rgba(56, 189, 248, 0.45);
            color: #38bdf8 !important;
        }
        .eduplay-btn-map:hover {
            background: rgba(56, 189, 248, 0.32);
            border-color: #38bdf8;
            color: #ffffff !important;
            box-shadow: 0 0 18px rgba(56, 189, 248, 0.45);
        }
        .eduplay-btn-exit {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.45);
            color: #ef4444 !important;
        }
        .eduplay-btn-exit:hover {
            background: rgba(239, 68, 68, 0.32);
            border-color: #ef4444;
            color: #ffffff !important;
            box-shadow: 0 0 18px rgba(239, 68, 68, 0.45);
        }
        .eduplay-btn-pause {
            background: rgba(251, 191, 36, 0.15);
            border-color: rgba(251, 191, 36, 0.45);
            color: #fbbf24 !important;
        }
        .eduplay-btn-pause:hover {
            background: rgba(251, 191, 36, 0.32);
            border-color: #fbbf24;
            color: #ffffff !important;
            box-shadow: 0 0 18px rgba(251, 191, 36, 0.45);
        }
        .eduplay-btn-pause.paused {
            background: rgba(52, 211, 153, 0.2);
            border-color: rgba(52, 211, 153, 0.5);
            color: #34d399 !important;
        }


        /* Pill variant for modals, end-screens, and banners (Geometry Grid pill badge style) */
        .eduplay-nav-btn.eduplay-btn-pill,
        .modal .eduplay-nav-btn,
        .modal-footer .eduplay-nav-btn,
        .end-screen .eduplay-nav-btn,
        .winner-card .eduplay-nav-btn,
        .pause-card .eduplay-nav-btn,
        .pause-box .eduplay-nav-btn,
        .mbox .eduplay-nav-btn,
        .bnr-box .eduplay-nav-btn,
        .stack .eduplay-nav-btn,
        .btn-row .eduplay-nav-btn {
            width: auto;
            height: auto;
            min-width: unset;
            min-height: unset;
            border-radius: 50px;
            padding: 8px 18px;
            gap: 8px;
            font-size: 0.88rem;
            font-weight: 800;
            letter-spacing: 0.3px;
        }
        .eduplay-nav-btn.eduplay-btn-pill span,
        .modal .eduplay-nav-btn span,
        .modal-footer .eduplay-nav-btn span,
        .end-screen .eduplay-nav-btn span,
        .winner-card .eduplay-nav-btn span,
        .pause-card .eduplay-nav-btn span,
        .pause-box .eduplay-nav-btn span,
        .mbox .eduplay-nav-btn span,
        .bnr-box .eduplay-nav-btn span,
        .stack .eduplay-nav-btn span,
        .btn-row .eduplay-nav-btn span {
            display: inline;
        }

        [data-bs-theme="light"] .eduplay-btn-map {
            background: rgba(14, 165, 233, 0.12);
            border-color: rgba(14, 165, 233, 0.5);
            color: #0284c7 !important;
        }
        [data-bs-theme="light"] .eduplay-btn-map:hover {
            background: #e0f2fe;
            border-color: #0284c7;
            color: #0369a1 !important;
            box-shadow: 0 0 15px rgba(14, 165, 233, 0.3);
        }
        [data-bs-theme="light"] .eduplay-btn-exit {
            background: rgba(239, 68, 68, 0.12);
            border-color: rgba(239, 68, 68, 0.45);
            color: #dc2626 !important;
        }
        [data-bs-theme="light"] .eduplay-btn-exit:hover {
            background: #fee2e2;
            border-color: #dc2626;
            color: #b91c1c !important;
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.3);
        }

        /* ── Universal In-Game Navigation Exit Confirmation Modal ── */
        .eduplay-exit-overlay {
            position: fixed;
            inset: 0;
            background: rgba(3, 7, 18, 0.85);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            z-index: 10005;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: eduplayFadeIn .22s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .eduplay-exit-backdrop {
            position: absolute;
            inset: 0;
            cursor: pointer;
        }
        .eduplay-exit-card {
            position: relative;
            background: linear-gradient(160deg, #0d1222 0%, #151d32 50%, #101728 100%);
            border: 1.5px solid rgba(239, 68, 68, 0.35);
            border-radius: 26px;
            padding: 34px 28px 28px;
            max-width: 420px;
            width: 92%;
            text-align: center;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.75), 0 0 40px rgba(239, 68, 68, 0.15);
            animation: eduplayCardPop .26s cubic-bezier(0.34, 1.56, 0.64, 1);
            user-select: none;
        }
        @keyframes eduplayFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes eduplayCardPop {
            from { opacity: 0; transform: scale(0.9) translateY(12px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .eduplay-exit-icon-wrap {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: rgba(239, 68, 68, 0.14);
            border: 2px solid rgba(239, 68, 68, 0.35);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            box-shadow: 0 0 24px rgba(239, 68, 68, 0.25);
        }
        .eduplay-exit-icon {
            font-size: 2.2rem;
            line-height: 1;
            filter: drop-shadow(0 2px 8px rgba(0,0,0,0.4));
        }
        .eduplay-exit-title {
            font-family: 'Outfit', 'Space Grotesk', sans-serif;
            font-weight: 800;
            font-size: 1.45rem;
            color: #ffffff;
            margin-bottom: 8px;
            letter-spacing: -0.3px;
        }
        .eduplay-exit-message {
            color: #94a3b8;
            font-size: 0.92rem;
            line-height: 1.55;
            margin-bottom: 18px;
            padding: 0 6px;
        }
        .eduplay-exit-dest-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 50px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
            font-size: 0.84rem;
            font-weight: 700;
            margin-bottom: 24px;
        }
        .eduplay-exit-dest-chip strong {
            color: #38bdf8;
        }
        .eduplay-exit-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }
        .eduplay-exit-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 14px;
            font-family: 'Outfit', sans-serif;
            font-size: 0.95rem;
            font-weight: 800;
            cursor: pointer;
            border: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none !important;
        }
        .eduplay-exit-btn-cancel {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #e2e8f0;
        }
        .eduplay-exit-btn-cancel:hover {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            transform: translateY(-1px);
        }
        .eduplay-exit-btn-confirm {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #ffffff;
            box-shadow: 0 4px 18px rgba(239, 68, 68, 0.4);
        }
        .eduplay-exit-btn-confirm:hover {
            background: linear-gradient(135deg, #f87171 0%, #ef4444 100%);
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(239, 68, 68, 0.55);
        }
        [data-bs-theme="light"] .eduplay-exit-card {
            background: #ffffff;
            border-color: rgba(239, 68, 68, 0.3);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
        }
        [data-bs-theme="light"] .eduplay-exit-title {
            color: #0f172a;
        }
        [data-bs-theme="light"] .eduplay-exit-message {
            color: #64748b;
        }
        [data-bs-theme="light"] .eduplay-exit-dest-chip {
            background: #f1f5f9;
            border-color: #e2e8f0;
            color: #475569;
        }
        [data-bs-theme="light"] .eduplay-exit-btn-cancel {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #334155;
        }
        [data-bs-theme="light"] .eduplay-exit-btn-cancel:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
    </style>
    @stack('styles')
</head>
<body class="@if(Auth::check() && Auth::user()->role === 'student') student-view @elseif(Auth::check() && Auth::user()->role === 'teacher') teacher-view @elseif(Auth::check() && Auth::user()->role === 'admin') admin-view @endif">

    @php
        $hideNav = View::hasSection('hide-nav') || request()->routeIs('student.play') || request()->is('student/play*') || request()->is('games/*');
    @endphp

    <!-- ── NAVBAR (hidden on game pages) ── -->
    @if(!$hideNav)
    <nav class="app-nav">
        <div class="nav-inner" style="max-width:1320px;margin:0 auto;width:100%;">

            <!-- Brand -->
            <a href="{{ url('/') }}" class="nav-brand">
                <img src="{{ asset('images/logo.png') }}" alt="EduPlay Logo">
            </a>

            <!-- Right side -->
            <div class="nav-right">
                @auth
                <!-- Theme toggle -->
                <button class="theme-btn" id="globalThemeToggle" onclick="toggleTheme()">
                    <i class="bi bi-moon-stars-fill" id="globalThemeIcon"></i>
                    <span id="globalThemeText" class="d-none d-sm-inline">Dark</span>
                </button>

                <!-- Notification Bell - Link on Mobile, Dropdown on Desktop -->
                <div class="dropdown">
                    @php
                        $isNotificationPage = request()->routeIs('notifications.index');
                    @endphp
                    
                    <!-- Desktop: Button with dropdown -->
                    <button class="notif-bell notif-bell-desktop {{ $isNotificationPage ? 'active-page' : '' }}" 
                            id="notificationDropdown" 
                            type="button" 
                            title="Notifications"
                            @if($isNotificationPage) disabled @endif>
                        <i class="bi bi-bell-fill"></i>
                        @if(Auth::user()->unreadNotificationsCount() > 0)
                            <span class="notif-badge" id="notifBadgeCount">{{ Auth::user()->unreadNotificationsCount() }}</span>
                        @endif
                    </button>
                    
                    <!-- Mobile: Direct link to notifications page -->
                    @if($isNotificationPage)
                        <span class="notif-bell notif-bell-mobile active-page" title="Notifications">
                            <i class="bi bi-bell-fill"></i>
                            @if(Auth::user()->unreadNotificationsCount() > 0)
                                <span class="notif-badge">{{ Auth::user()->unreadNotificationsCount() }}</span>
                            @endif
                        </span>
                    @else
                        <a href="{{ route('notifications.index') }}" class="notif-bell notif-bell-mobile" title="Notifications">
                            <i class="bi bi-bell-fill"></i>
                            @if(Auth::user()->unreadNotificationsCount() > 0)
                                <span class="notif-badge">{{ Auth::user()->unreadNotificationsCount() }}</span>
                            @endif
                        </a>
                    @endif
                    
                    <!-- Dropdown menu (desktop only) -->
                    <div class="dropdown-menu dropdown-menu-end notif-dropdown-responsive" id="notificationDropdownMenu" aria-labelledby="notificationDropdown">
                        <div class="notif-dropdown-header">
                            <div class="d-flex align-items-center justify-content-between">
                                <h6 class="mb-0 fw-bold notif-dropdown-title">
                                    <i class="bi bi-bell-fill me-2" style="color:#00E5FF;"></i>Notifications
                                </h6>
                                <a href="{{ route('notifications.index') }}" class="btn btn-sm notif-view-all-btn">
                                    View All
                                </a>
                            </div>
                        </div>
                        <div id="notificationDropdownContent" class="notif-dropdown-body">
                            <div class="text-center py-4" style="color:#8b9bb8;">
                                <div class="spinner-border spinner-border-sm" role="status" style="color:#00E5FF;">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mb-0 mt-2" style="font-size:13px;color:#8b9bb8;">Loading notifications...</p>
                            </div>
                        </div>
                        <div class="notif-dropdown-footer">
                            <button onclick="markAllNotificationsRead()" class="btn btn-sm w-100 notif-mark-read-btn">
                                <i class="bi bi-check-all me-1"></i>Mark All as Read
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Profile Button (Teachers only) -->
                @if(Auth::user()->role === 'teacher')
                <a href="{{ route('teacher.profile.show') }}" class="notif-bell" title="My Profile">
                    <i class="bi bi-person-circle"></i>
                </a>
                @endif

                <!-- User pill -->
                <div class="user-pill d-none d-sm-flex">
                    <div class="user-avatar">{{ strtoupper(substr(Auth::user()->name,0,1)) }}</div>
                    <span class="user-name">{{ Auth::user()->display_name ?: Auth::user()->name }}</span>
                </div>

                <!-- Logout -->
                <form id="global-logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
                <a href="#" class="logout-btn" title="Sign out"
                   data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Sign out"
                   onclick="event.preventDefault(); confirmLogout();">
                    <i class="bi bi-power" style="font-size:1rem;"></i>
                    <span class="d-none d-sm-inline">Sign out</span>
                </a>
                @endauth
            </div>
        </div>
    </nav>
    @endif

    <!-- ── MAIN ── -->
    <main style="min-height:{{ $hideNav ? '100vh' : 'calc(100vh - 58px)' }}" class="{{ $hideNav ? 'full-height' : '' }}">
        <div class="px-0" style="{{ $hideNav ? 'height:100%;display:flex;flex-direction:column;' : '' }}">
            @if(!View::hasSection('hide-flash-alerts'))
                @if(session('success'))
                <div class="container-fluid px-4 pt-3">
                    <div class="flash-alert" style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.25);color:#6ee7b7;">
                        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
                    </div>
                </div>
                @endif
                @if(session('error'))
                <div class="container-fluid px-4 pt-3">
                    <div class="flash-alert" style="background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);color:#fca5a5;">
                        <i class="bi bi-exclamation-circle-fill"></i> {{ session('error') }}
                    </div>
                </div>
                @endif
            @endif
            @yield('content')
        </div>
    </main>

    <!-- ── Global Confirmation Modal ── Responsive v2.1 -->
    <div id="confirmModal" class="confirm-modal-overlay">
      <div id="confirmBackdrop" class="confirm-modal-backdrop" onclick="closeConfirmModal()"></div>
      <div class="confirm-modal-content">
        <div id="confirmIconWrap" class="confirm-modal-icon-wrap">
          <i id="confirmIcon" class="bi bi-question-circle-fill confirm-modal-icon"></i>
        </div>
        <h5 id="confirmTitle" class="confirm-modal-title">Confirm Action</h5>
        <p id="confirmMessage" class="confirm-modal-message">Are you sure you want to proceed?</p>
        <div class="confirm-modal-actions">
          <button onclick="closeConfirmModal()" class="confirm-modal-btn confirm-modal-btn-cancel"
            onmouseover="this.style.background='rgba(255,255,255,.15)';this.style.borderColor='rgba(255,255,255,.25)';this.style.color='#fff'" 
            onmouseout="this.style.background='rgba(255,255,255,.08)';this.style.borderColor='rgba(255,255,255,.15)';this.style.color='rgba(255,255,255,.75)'">
            <i class="bi bi-x-lg me-1" style="font-size:.8rem;"></i>Cancel
          </button>
          <button id="confirmButton" onclick="confirmModalAction()" class="confirm-modal-btn confirm-modal-btn-confirm"
            onmouseover="this.style.background='rgba(59,130,246,.35)';this.style.borderColor='rgba(59,130,246,.55)';this.style.color='#93c5fd'" 
            onmouseout="this.style.background='rgba(59,130,246,.2)';this.style.borderColor='rgba(59,130,246,.4)';this.style.color='#60a5fa'">
            <i id="confirmButtonIcon" class="bi bi-check-circle-fill me-1"></i><span id="confirmButtonText">Confirm</span>
          </button>
        </div>
      </div>
    </div>
    
    <style>
      /* Confirmation Modal - Responsive Styles */
      .confirm-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 16px;
      }
      
      .confirm-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(4, 2, 10, 0.75);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
      }
      
      .confirm-modal-content {
        position: relative;
        background: linear-gradient(145deg, #0f0c24, #1a1035);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 20px;
        padding: 36px 24px;
        max-width: 420px;
        width: 100%;
        text-align: center;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.6);
        animation: confirmSlideIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
      }
      
      .confirm-modal-icon-wrap {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: rgba(59, 130, 246, 0.15);
        border: 1.5px solid rgba(59, 130, 246, 0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        animation: confirmIconPop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) 0.1s both;
      }
      
      .confirm-modal-icon {
        font-size: 1.8rem;
        color: #60a5fa;
      }
      
      .confirm-modal-title {
        font-family: 'Inter', sans-serif;
        font-weight: 800;
        color: #fff;
        margin-bottom: 10px;
        font-size: 1.15rem;
        line-height: 1.3;
      }
      
      .confirm-modal-message {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        margin-bottom: 28px;
        line-height: 1.6;
        padding: 0 10px;
      }
      
      .confirm-modal-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
      }
      
      .confirm-modal-btn {
        flex: 1;
        min-width: 120px;
        max-width: 150px;
        padding: 11px 16px;
        border-radius: 12px;
        font-size: 0.88rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
        border: none;
        outline: none;
      }
      
      .confirm-modal-btn-cancel {
        border: 1px solid rgba(255, 255, 255, 0.15);
        background: rgba(255, 255, 255, 0.08);
        color: rgba(255, 255, 255, 0.75);
      }
      
      .confirm-modal-btn-confirm {
        border: 1px solid rgba(59, 130, 246, 0.4);
        background: rgba(59, 130, 246, 0.2);
        color: #60a5fa;
      }
      
      /* Mobile Responsive Styles */
      @media (max-width: 576px) {
        .confirm-modal-overlay {
          padding: 12px;
          align-items: flex-end;
        }
        
        .confirm-modal-content {
          padding: 28px 20px;
          border-radius: 20px 20px 0 0;
          max-width: 100%;
          animation: confirmSlideUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        
        .confirm-modal-icon-wrap {
          width: 56px;
          height: 56px;
          margin-bottom: 16px;
        }
        
        .confirm-modal-icon {
          font-size: 1.5rem;
        }
        
        .confirm-modal-title {
          font-size: 1.05rem;
          margin-bottom: 8px;
        }
        
        .confirm-modal-message {
          font-size: 0.85rem;
          margin-bottom: 24px;
          padding: 0 5px;
        }
        
        .confirm-modal-actions {
          gap: 10px;
          flex-direction: column-reverse;
        }
        
        .confirm-modal-btn {
          flex: none;
          width: 100%;
          max-width: 100%;
          padding: 13px 16px;
          font-size: 0.9rem;
        }
      }
      
      /* Extra small devices */
      @media (max-width: 375px) {
        .confirm-modal-content {
          padding: 24px 16px;
        }
        
        .confirm-modal-icon-wrap {
          width: 52px;
          height: 52px;
        }
        
        .confirm-modal-icon {
          font-size: 1.4rem;
        }
        
        .confirm-modal-title {
          font-size: 1rem;
        }
        
        .confirm-modal-message {
          font-size: 0.82rem;
        }
      }
      
      /* Landscape mobile */
      @media (max-height: 500px) and (orientation: landscape) {
        .confirm-modal-overlay {
          align-items: center;
        }
        
        .confirm-modal-content {
          border-radius: 16px;
          padding: 20px 24px;
          max-height: 90vh;
          overflow-y: auto;
        }
        
        .confirm-modal-icon-wrap {
          width: 48px;
          height: 48px;
          margin-bottom: 12px;
        }
        
        .confirm-modal-icon {
          font-size: 1.3rem;
        }
        
        .confirm-modal-title {
          font-size: 0.95rem;
          margin-bottom: 6px;
        }
        
        .confirm-modal-message {
          font-size: 0.8rem;
          margin-bottom: 16px;
        }
        
        .confirm-modal-actions {
          flex-direction: row;
          gap: 8px;
        }
        
        .confirm-modal-btn {
          padding: 9px 12px;
          font-size: 0.82rem;
        }
      }
      
      @keyframes confirmSlideIn {
        from {
          opacity: 0;
          transform: translateY(-20px) scale(0.95);
        }
        to {
          opacity: 1;
          transform: translateY(0) scale(1);
        }
      }
      
      @keyframes confirmSlideUp {
        from {
          opacity: 0;
          transform: translateY(100%);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }
      
      @keyframes confirmIconPop {
        0% {
          transform: scale(0);
          opacity: 0;
        }
        50% {
          transform: scale(1.1);
        }
        100% {
          transform: scale(1);
          opacity: 1;
        }
      }
    </style>

    <!-- ── Logout confirmation modal ── -->
    <div id="logoutModal" style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;">
      <div id="logoutBackdrop" style="position:absolute;inset:0;background:rgba(4,2,10,.75);backdrop-filter:blur(6px);" onclick="closeLogoutModal()"></div>
      <div style="position:relative;background:linear-gradient(145deg,#0f0c24,#1a1035);border:1px solid rgba(255,255,255,.12);border-radius:20px;padding:36px 32px;max-width:380px;width:90%;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.6);">
        <div style="width:60px;height:60px;border-radius:50%;background:rgba(239,68,68,.15);border:1.5px solid rgba(239,68,68,.35);display:flex;align-items:center;justify-content:center;margin:0 auto 18px;">
          <i class="bi bi-power" style="font-size:1.6rem;color:#fca5a5;"></i>
        </div>
        <h5 style="font-family:'Inter',sans-serif;font-weight:800;color:#fff;margin-bottom:8px;font-size:1.1rem;">Sign out?</h5>
        <p style="color:rgba(255,255,255,.45);font-size:.85rem;margin-bottom:26px;line-height:1.55;">Your progress is saved. You can jump back in anytime!</p>
        <div style="display:flex;gap:10px;justify-content:center;">
          <button onclick="closeLogoutModal()" style="flex:1;max-width:140px;padding:10px 0;border-radius:12px;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);color:rgba(255,255,255,.6);font-size:.85rem;font-weight:700;cursor:pointer;transition:background .15s;"
            onmouseover="this.style.background='rgba(255,255,255,.12)'" onmouseout="this.style.background='rgba(255,255,255,.06)'">Stay</button>
          <button onclick="document.getElementById('global-logout-form').submit()" style="flex:1;max-width:140px;padding:10px 0;border-radius:12px;border:1px solid rgba(239,68,68,.35);background:rgba(239,68,68,.18);color:#fca5a5;font-size:.85rem;font-weight:700;cursor:pointer;transition:background .15s;"
            onmouseover="this.style.background='rgba(239,68,68,.32)'" onmouseout="this.style.background='rgba(239,68,68,.18)'"><i class="bi bi-power me-1"></i>Sign out</button>
        </div>
      </div>
    </div>

    <!-- ── Universal In-Game Navigation Exit Confirmation Modal ── -->
    <div class="eduplay-exit-overlay" id="eduplayExitModal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="eduplayExitTitle">
      <div class="eduplay-exit-backdrop" onclick="eduplayCancelExit()"></div>
      <div class="eduplay-exit-card">
        <div class="eduplay-exit-icon-wrap">
          <span class="eduplay-exit-icon" id="eduplayExitIcon">🚪</span>
        </div>
        <h3 class="eduplay-exit-title" id="eduplayExitTitle">Exit to Progress?</h3>
        <p class="eduplay-exit-message" id="eduplayExitMessage">Your current progress in this round or level hasn't been saved yet. Are you sure you want to exit?</p>
        
        <div class="eduplay-exit-dest-chip" id="eduplayExitChip">
          <i class="bi bi-bar-chart-line-fill text-warning"></i> Destination: <strong id="eduplayExitDestName">My Progress</strong>
        </div>

        <div class="eduplay-exit-actions">
          <button type="button" class="eduplay-exit-btn eduplay-exit-btn-cancel" onclick="eduplayCancelExit()">
            <i class="bi bi-arrow-left"></i> Stay &amp; Play
          </button>
          <button type="button" class="eduplay-exit-btn eduplay-exit-btn-confirm" id="eduplayExitConfirmBtn" onclick="eduplayConfirmExit()">
            <i class="bi bi-box-arrow-right"></i> Yes, Exit
          </button>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Modal Scripts v2.0.1 - 2026-12-07 -->
    <script>
    // Init Bootstrap tooltips
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
            new bootstrap.Tooltip(el);
        });
    });

    // Global theme toggle — syncs with dashboard toggle if present
    function toggleTheme() {
        const html  = document.getElementById('html-root');
        const icon  = document.getElementById('globalThemeIcon');
        const text  = document.getElementById('globalThemeText');
        const isDark = html.getAttribute('data-bs-theme') !== 'light';
        if (isDark) {
            html.setAttribute('data-bs-theme','light');
            icon.className = 'bi bi-sun-fill';
            text.textContent = 'Light';
            localStorage.setItem('theme','light');
        } else {
            html.removeAttribute('data-bs-theme');
            icon.className = 'bi bi-moon-stars-fill';
            text.textContent = 'Dark';
            localStorage.setItem('theme','dark');
        }
        // sync dashboard toggle if present
        const db = document.getElementById('themeToggle');
        if (db) db.dispatchEvent(new Event('sync-theme'));
    }

    // Restore saved theme
    (function(){
        const saved = localStorage.getItem('theme');
        if (saved === 'light') {
            document.getElementById('html-root').setAttribute('data-bs-theme','light');
            const icon = document.getElementById('globalThemeIcon');
            const text = document.getElementById('globalThemeText');
            if(icon) icon.className = 'bi bi-sun-fill';
            if(text) text.textContent = 'Light';
        }
    })();

    // Logout confirmation
    function confirmLogout() {
        document.getElementById('logoutModal').style.display = 'flex';
    }
    function closeLogoutModal() {
        document.getElementById('logoutModal').style.display = 'none';
    }
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') {
            closeLogoutModal();
            closeConfirmModal();
        }
    });

    // Global confirmation modal - Enhanced v2.0
    let confirmModalCallback = null;
    
    function showConfirmModal(message, title = 'Confirm Action', options = {}) {
        console.log('showConfirmModal called with:', { message, title, options });
        return new Promise((resolve) => {
            // Determine modal type (default, danger, warning, success, info)
            const type = options.type || 'default';
            
            // Icon configurations for different types
            const typeConfig = {
                'danger': {
                    icon: 'bi-exclamation-octagon-fill',
                    iconColor: '#f87171',
                    bgColor: 'rgba(239,68,68,.15)',
                    borderColor: 'rgba(239,68,68,.35)',
                    btnBg: 'rgba(239,68,68,.2)',
                    btnBorder: 'rgba(239,68,68,.4)',
                    btnColor: '#fca5a5',
                    btnHoverBg: 'rgba(239,68,68,.35)',
                    btnHoverBorder: 'rgba(239,68,68,.55)',
                    btnHoverColor: '#fecaca',
                    btnText: 'Confirm',
                    btnIcon: 'bi-trash-fill'
                },
                'warning': {
                    icon: 'bi-exclamation-triangle-fill',
                    iconColor: '#fbbf24',
                    bgColor: 'rgba(251,191,36,.15)',
                    borderColor: 'rgba(251,191,36,.35)',
                    btnBg: 'rgba(251,191,36,.2)',
                    btnBorder: 'rgba(251,191,36,.4)',
                    btnColor: '#fbbf24',
                    btnHoverBg: 'rgba(251,191,36,.35)',
                    btnHoverBorder: 'rgba(251,191,36,.55)',
                    btnHoverColor: '#fcd34d',
                    btnText: 'Proceed',
                    btnIcon: 'bi-exclamation-triangle-fill'
                },
                'success': {
                    icon: 'bi-check-circle-fill',
                    iconColor: '#4ade80',
                    bgColor: 'rgba(34,197,94,.15)',
                    borderColor: 'rgba(34,197,94,.35)',
                    btnBg: 'rgba(34,197,94,.2)',
                    btnBorder: 'rgba(34,197,94,.4)',
                    btnColor: '#4ade80',
                    btnHoverBg: 'rgba(34,197,94,.35)',
                    btnHoverBorder: 'rgba(34,197,94,.55)',
                    btnHoverColor: '#86efac',
                    btnText: 'Confirm',
                    btnIcon: 'bi-check-circle-fill'
                },
                'info': {
                    icon: 'bi-info-circle-fill',
                    iconColor: '#60a5fa',
                    bgColor: 'rgba(59,130,246,.15)',
                    borderColor: 'rgba(59,130,246,.35)',
                    btnBg: 'rgba(59,130,246,.2)',
                    btnBorder: 'rgba(59,130,246,.4)',
                    btnColor: '#60a5fa',
                    btnHoverBg: 'rgba(59,130,246,.35)',
                    btnHoverBorder: 'rgba(59,130,246,.55)',
                    btnHoverColor: '#93c5fd',
                    btnText: 'Confirm',
                    btnIcon: 'bi-info-circle-fill'
                },
                'default': {
                    icon: 'bi-question-circle-fill',
                    iconColor: '#60a5fa',
                    bgColor: 'rgba(59,130,246,.15)',
                    borderColor: 'rgba(59,130,246,.35)',
                    btnBg: 'rgba(59,130,246,.2)',
                    btnBorder: 'rgba(59,130,246,.4)',
                    btnColor: '#60a5fa',
                    btnHoverBg: 'rgba(59,130,246,.35)',
                    btnHoverBorder: 'rgba(59,130,246,.55)',
                    btnHoverColor: '#93c5fd',
                    btnText: 'Confirm',
                    btnIcon: 'bi-check-circle-fill'
                }
            };
            
            const config = typeConfig[type] || typeConfig['default'];
            
            // Update modal content
            document.getElementById('confirmTitle').textContent = title;
            document.getElementById('confirmMessage').textContent = message;
            
            // Update icon
            const iconWrap = document.getElementById('confirmIconWrap');
            const icon = document.getElementById('confirmIcon');
            iconWrap.style.background = config.bgColor;
            iconWrap.style.borderColor = config.borderColor;
            icon.className = `bi ${config.icon}`;
            icon.style.color = config.iconColor;
            
            // Update button
            const btn = document.getElementById('confirmButton');
            const btnIcon = document.getElementById('confirmButtonIcon');
            const btnText = document.getElementById('confirmButtonText');
            
            btn.style.background = config.btnBg;
            btn.style.borderColor = config.btnBorder;
            btn.style.color = config.btnColor;
            btn.setAttribute('data-hover-bg', config.btnHoverBg);
            btn.setAttribute('data-hover-border', config.btnHoverBorder);
            btn.setAttribute('data-hover-color', config.btnHoverColor);
            btn.setAttribute('data-normal-bg', config.btnBg);
            btn.setAttribute('data-normal-border', config.btnBorder);
            btn.setAttribute('data-normal-color', config.btnColor);
            
            btnIcon.className = `bi ${config.btnIcon} me-1`;
            btnText.textContent = options.confirmText || config.btnText;
            
            // Update hover handlers
            btn.onmouseover = function() {
                this.style.background = this.getAttribute('data-hover-bg');
                this.style.borderColor = this.getAttribute('data-hover-border');
                this.style.color = this.getAttribute('data-hover-color');
            };
            btn.onmouseout = function() {
                this.style.background = this.getAttribute('data-normal-bg');
                this.style.borderColor = this.getAttribute('data-normal-border');
                this.style.color = this.getAttribute('data-normal-color');
            };
            
            // Show modal
            document.getElementById('confirmModal').style.display = 'flex';
            
            // Store the callback
            confirmModalCallback = resolve;
        });
    }
    
    function closeConfirmModal() {
        document.getElementById('confirmModal').style.display = 'none';
        if (confirmModalCallback) {
            confirmModalCallback(false);
            confirmModalCallback = null;
        }
    }
    
    function confirmModalAction() {
        document.getElementById('confirmModal').style.display = 'none';
        if (confirmModalCallback) {
            confirmModalCallback(true);
            confirmModalCallback = null;
        }
    }
    
    // Override native confirm for forms with onsubmit
    window.confirmAction = function(message, title, options) {
        return showConfirmModal(message, title || 'Confirm Action', options || {});
    };

    // ── Universal In-Game Navigation Exit Confirmation Coordinator ──
    let eduplayPendingExitUrl = null;
    let eduplayWasPlayingBeforeExit = false;

    function isEduplayGamePaused() {
        const pBtn = document.getElementById('pauseBtn') || document.getElementById('topPauseBtn') || document.getElementById('btnPauseGame');
        if (pBtn && pBtn.classList.contains('paused')) return true;

        if (typeof window.isPaused !== 'undefined' && window.isPaused) return true;
        if (typeof window.GameState !== 'undefined' && window.GameState && window.GameState.isPaused) return true;
        if (typeof window.S !== 'undefined' && window.S && window.S.paused) return true;
        if (typeof window.state !== 'undefined' && window.state && (window.state.isPaused || window.state.paused)) return true;

        const pOv = document.getElementById('pauseOverlay');
        if (pOv && (pOv.classList.contains('show') || pOv.classList.contains('active'))) return true;

        return false;
    }

    function eduplayPauseGame() {
        const currentlyPaused = isEduplayGamePaused();
        eduplayWasPlayingBeforeExit = !currentlyPaused;

        if (eduplayWasPlayingBeforeExit) {
            if (typeof window.togglePause === 'function') {
                try { window.togglePause(); } catch (err) { console.warn('togglePause error:', err); }
            } else {
                const pBtn = document.getElementById('pauseBtn') || document.getElementById('topPauseBtn') || document.getElementById('btnPauseGame');
                if (pBtn) pBtn.click();
            }
        }
    }

    function eduplayResumeGame() {
        if (eduplayWasPlayingBeforeExit) {
            if (isEduplayGamePaused()) {
                if (typeof window.togglePause === 'function') {
                    try { window.togglePause(); } catch (err) { console.warn('togglePause error:', err); }
                } else {
                    const pBtn = document.getElementById('pauseBtn') || document.getElementById('topPauseBtn') || document.getElementById('btnPauseGame');
                    if (pBtn) pBtn.click();
                }
            }
        }
        eduplayWasPlayingBeforeExit = false;
    }

    window.requestEduplayExit = function(url, destinationName) {
        if (!url || url === '#' || url.startsWith('javascript:')) return;
        eduplayPendingExitUrl = url;

        const isMap = destinationName ? destinationName.toLowerCase().includes('map') : (url.includes('/map') || url.includes('map'));
        const modal = document.getElementById('eduplayExitModal');
        const titleEl = document.getElementById('eduplayExitTitle');
        const destEl = document.getElementById('eduplayExitDestName');
        const iconEl = document.getElementById('eduplayExitIcon');

        if (titleEl) titleEl.textContent = isMap ? 'Return to Game Map?' : 'Exit to Game Arena?';
        if (destEl) destEl.textContent = isMap ? 'Game Map' : 'Game Arena';
        if (iconEl) iconEl.textContent = isMap ? '🗺️' : '🎮';

        eduplayPauseGame();

        if (modal) {
            modal.style.display = 'flex';
            const cancelBtn = modal.querySelector('.eduplay-exit-btn-cancel');
            if (cancelBtn) cancelBtn.focus();
        } else {
            if (confirm("Are you sure you want to exit? Any unsaved progress in this level will be lost.")) {
                window.location.href = url;
            }
        }
    };

    window.eduplayCancelExit = function() {
        const modal = document.getElementById('eduplayExitModal');
        if (modal) modal.style.display = 'none';
        eduplayResumeGame();
        eduplayPendingExitUrl = null;
    };

    window.eduplayConfirmExit = function() {
        if (eduplayPendingExitUrl) {
            const dest = eduplayPendingExitUrl;
            eduplayPendingExitUrl = null;
            window.location.href = dest;
        }
    };

    // Alias window.requestExit for geometry_grid and other direct callers
    window.requestExit = function(url, destName) {
        window.requestEduplayExit(url, destName);
    };

    // Global Keydown Handler for Exit Confirmation Modal
    document.addEventListener('keydown', function(e) {
        const modal = document.getElementById('eduplayExitModal');
        if (modal && modal.style.display === 'flex') {
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                eduplayCancelExit();
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                eduplayConfirmExit();
                return;
            }
        }
    }, true);

    // Global Capture Interceptor for all exit/map navigation buttons
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.eduplay-btn-exit, .eduplay-btn-map, [data-confirm-exit]');
        if (!btn) return;

        // Skip if inside the confirmation modal itself
        if (btn.closest('#eduplayExitModal')) return;

        let href = btn.getAttribute('href') || btn.dataset.href;
        if (href && href !== '#' && !href.startsWith('javascript:')) {
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
            
            const isMap = btn.classList.contains('eduplay-btn-map') || href.includes('map');
            let targetUrl = href;
            let destName = 'Game Map';

            if (!isMap || btn.classList.contains('eduplay-btn-exit')) {
                // When exiting, destination is the game arena page
                targetUrl = '{{ route("student.games") }}';
                destName = 'Game Arena';
            }

            window.requestEduplayExit(targetUrl, destName);
        }
    }, true);

    // Auto-dismiss all flash alerts after 3 seconds
    document.addEventListener('DOMContentLoaded', function() {
        // Find all alert elements (Bootstrap alerts and custom flash-alert)
        const alerts = document.querySelectorAll('.alert-dismissible, .alert[role="alert"], .flash-alert');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                // Use Bootstrap's Alert API if available
                if (typeof bootstrap !== 'undefined' && bootstrap.Alert && alert.classList.contains('alert')) {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    bsAlert.close();
                } else {
                    // Fallback: fade out manually
                    alert.style.transition = 'opacity 0.3s ease';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 300);
                }
            }, 3000);
        });
    });

    // Notification Dropdown - Initialize after DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        initializeNotificationDropdown();
    });

    function initializeNotificationDropdown() {
        let notificationsLoaded = false;
        let isDropdownOpen = false;

        const notifButton = document.getElementById('notificationDropdown');
        const notifMenu = document.getElementById('notificationDropdownMenu');
        
        if (!notifButton || !notifMenu) {
            console.warn('Notification dropdown elements not found');
            return;
        }

        // Manual toggle on button click
        notifButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (isDropdownOpen) {
                closeNotificationDropdown();
            } else {
                openNotificationDropdown();
            }
        });

        // Close when clicking outside
        document.addEventListener('click', function(e) {
            if (isDropdownOpen && !notifButton.contains(e.target) && !notifMenu.contains(e.target)) {
                closeNotificationDropdown();
            }
        });

        function openNotificationDropdown() {
            notifMenu.style.display = 'flex';
            isDropdownOpen = true;
            
            if (!notificationsLoaded) {
                loadNotifications();
            }
        }

        function closeNotificationDropdown() {
            notifMenu.style.display = 'none';
            isDropdownOpen = false;
        }

        function loadNotifications() {
            const content = document.getElementById('notificationDropdownContent');
            if (!content) {
                console.error('Notification dropdown content element not found');
                return;
            }
            
            fetch('{{ route("notifications.unread") }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('HTTP error ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    notificationsLoaded = true;
                    
                    if (!data.notifications || data.notifications.length === 0) {
                        content.innerHTML = `
                            <div class="text-center py-5" style="color:#8b9bb8;">
                                <i class="bi bi-bell-slash" style="font-size:48px;opacity:0.4;color:#4a5f7f;"></i>
                                <p class="mb-0 mt-2" style="font-size:13px;color:#8b9bb8;">No new notifications</p>
                            </div>
                        `;
                    } else {
                        content.innerHTML = data.notifications.map(notif => {
                            const isUnread = !notif.read_at;
                            const timeAgo = formatTimeAgo(notif.created_at);
                            
                            return `
                                <div class="notif-item ${isUnread ? 'unread' : ''}" style="padding:14px 20px;border-bottom:1px solid #1a4d5c;cursor:pointer;transition:background .2s;background:${isUnread ? 'linear-gradient(135deg, #0d2f3f, #1a2545)' : '#0d1d2e'};border-left:3px solid ${isUnread ? '#00E5FF' : 'transparent'};" onclick="markNotificationRead(${notif.id})" onmouseover="this.style.background='${isUnread ? 'linear-gradient(135deg, #10395a, #1f2d58)' : '#12253a'}'" onmouseout="this.style.background='${isUnread ? 'linear-gradient(135deg, #0d2f3f, #1a2545)' : '#0d1d2e'}'">
                                    <div class="d-flex align-items-start gap-2">
                                        ${isUnread ? '<div style="width:8px;height:8px;background:#00E5FF;border-radius:50%;margin-top:6px;flex-shrink:0;box-shadow:0 0 8px rgba(0,229,255,0.5);"></div>' : '<div style="width:8px;flex-shrink:0;"></div>'}
                                        <div style="flex:1;min-width:0;">
                                            <div style="color:#ffffff;font-size:14px;font-weight:${isUnread ? '700' : '500'};margin-bottom:4px;">${notif.title}</div>
                                            <div style="color:#a8b8d1;font-size:13px;line-height:1.4;margin-bottom:6px;">${notif.message}</div>
                                            <div style="color:#6b8099;font-size:11px;display:flex;align-items:center;gap:6px;">
                                                <i class="bi bi-clock" style="color:#00E5FF;"></i>${timeAgo}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }).join('');
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                    content.innerHTML = `
                        <div class="text-center py-4" style="color:#ff6b7a;">
                            <i class="bi bi-exclamation-circle" style="font-size:32px;color:#ff6b7a;"></i>
                            <p class="mb-0 mt-2" style="font-size:13px;color:#ff6b7a;">Failed to load notifications</p>
                            <p class="mb-0" style="font-size:11px;color:#8b9bb8;">${error.message}</p>
                        </div>
                    `;
                });
        }

        window.markNotificationRead = function(notificationId) {
            console.log('Marking notification as read:', notificationId);
            
            fetch(`/notifications/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                console.log('Mark read response status:', response.status);
                if (!response.ok) {
                    throw new Error('HTTP error ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Mark read response:', data);
                // Reload notifications
                notificationsLoaded = false;
                loadNotifications();
                
                // Update badge count
                updateNotificationBadge();
            })
            .catch(error => {
                console.error('Error marking notification as read:', error);
            });
        };

        window.markAllNotificationsRead = function() {
            console.log('Marking all notifications as read...');
            
            fetch('{{ route("notifications.mark-all-read") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                return response.text().then(text => {
                    console.log('Raw response:', text);
                    if (!response.ok) {
                        throw new Error('HTTP error ' + response.status + ': ' + text);
                    }
                    try {
                        return JSON.parse(text);
                    } catch(e) {
                        console.error('JSON parse error:', e);
                        throw new Error('Invalid JSON response: ' + text.substring(0, 100));
                    }
                });
            })
            .then(data => {
                console.log('Mark all response:', data);
                // Reload notifications
                notificationsLoaded = false;
                loadNotifications();
                
                // Update badge count
                updateNotificationBadge();
                
                // Show success message
                console.log('✅ All notifications marked as read');
            })
            .catch(error => {
                console.error('Error marking all notifications as read:', error);
                alert('Failed to mark all notifications as read: ' + error.message);
            });
        };

        function updateNotificationBadge() {
            const badge = document.getElementById('notifBadgeCount');
            fetch('{{ route("notifications.unread") }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            })
                .then(response => response.json())
                .then(data => {
                    if (data.count > 0) {
                        if (badge) {
                            badge.textContent = data.count;
                        } else {
                            // Create badge if it doesn't exist
                            const bell = document.getElementById('notificationDropdown');
                            if (bell) {
                                const newBadge = document.createElement('span');
                                newBadge.className = 'notif-badge';
                                newBadge.id = 'notifBadgeCount';
                                newBadge.textContent = data.count;
                                bell.appendChild(newBadge);
                            }
                        }
                    } else {
                        if (badge) {
                            badge.remove();
                        }
                    }
                })
                .catch(error => {
                    console.error('Error updating badge count:', error);
                });
        }

        function formatTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return 'Just now';
            if (seconds < 3600) return Math.floor(seconds / 60) + ' min ago';
            if (seconds < 86400) return Math.floor(seconds / 3600) + ' hr ago';
            if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
            return date.toLocaleDateString();
        }
    }
    
    </script>
    @stack('scripts')
</body>
</html>
