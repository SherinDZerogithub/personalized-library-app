<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leaf — Your personal library</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700;9..144,800&family=Karla:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ============ Enhanced CSS Variables ============ */
        :root {
            --ink: #20291f;
            --muted: #6c7a67;
            --moss: #2f5233;
            --moss-dark: #182a1c;
            --moss-deeper: #0f1d13;
            --brass: #b8863a;
            --brass-light: #e0ab5b;
            --clay: #a24b3f;
            --paper: #f6f1e2;
            --card: #fffdf7;
            --sage: #e2e9d9;
            --line: #e6dfc7;
            --white: #fff;
            --shadow-sm: 0 2px 8px rgba(24,42,28,.08);
            --shadow-md: 0 12px 30px rgba(24,42,28,.12);
            --shadow-lg: 0 24px 60px rgba(15,29,19,.22);
            --shadow-xl: 0 32px 80px rgba(15,29,19,.28);
            --ease: cubic-bezier(.16,1,.3,1);
            --serif: 'Fraunces', serif;
            --sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Karla', sans-serif;
        }

        /* ============ Reset & Base ============ */
        * { box-sizing: border-box }
        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: var(--sans);
            background-image: 
                radial-gradient(rgba(47,82,51,.04) 1px, transparent 1px),
                radial-gradient(rgba(47,82,51,.02) 1px, transparent 1px);
            background-size: 24px 24px, 48px 48px;
            background-position: 0 0, 12px 12px;
        }

        /* ============ Animations ============ */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 20px rgba(184,134,58,.2); }
            50% { box-shadow: 0 0 40px rgba(184,134,58,.4); }
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        @media (prefers-reduced-motion: no-preference) {
            .animate-in { animation: fadeInUp 0.6s var(--ease) both; }
            .book-card, .trending .book-card, .discovery .book-card, .stat-card {
                animation: fadeInUp 0.5s var(--ease) both;
            }
        }

        .book-card { animation-delay: 0.05s; }
        .book-card:nth-child(2) { animation-delay: 0.1s; }
        .book-card:nth-child(3) { animation-delay: 0.15s; }
        .book-card:nth-child(4) { animation-delay: 0.2s; }

        /* ============ Enhanced Topbar ============ */
        .topbar {
            height: 80px;
            background: var(--moss-dark);
            border-bottom: 1px solid var(--moss-deeper);
            display: flex;
            align-items: center;
            padding: 0 max(4vw, 32px);
            gap: 48px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 8px 32px rgba(15,29,19,.3);
            backdrop-filter: blur(10px);
        }

        .brand {
            font: 700 28px var(--serif);
            color: var(--paper);
            text-decoration: none;
            display: flex;
            align-items: center;
            letter-spacing: 0.3px;
            transition: all 0.3s var(--ease);
        }
        .brand:hover {
            transform: scale(1.05);
        }
        .brand span {
            display: inline-grid;
            place-items: center;
            background: linear-gradient(155deg, var(--brass-light), var(--brass));
            color: var(--moss-deeper);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 12px;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(184,134,58,.4);
            animation: pulse 3s var(--ease) infinite;
        }

        .search {
            display: flex;
            max-width: 540px;
            flex: 1;
            margin: auto;
        }
        .search input {
            width: 100%;
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 28px;
            padding: 14px 24px;
            background: rgba(255,255,255,.1);
            color: var(--paper);
            font-family: var(--sans);
            font-size: 15px;
            transition: all 0.3s var(--ease);
            backdrop-filter: blur(5px);
        }
        .search input::placeholder {
            color: rgba(246,241,226,.6);
        }
        .search input:focus {
            outline: none;
            background: rgba(255,255,255,.18);
            border-color: var(--brass-light);
            box-shadow: 0 0 0 4px rgba(224,171,91,.15), 0 8px 24px rgba(0,0,0,.2);
            transform: translateY(-1px);
        }
        .search button { display: none }

        .profile {
            display: flex;
            align-items: center;
            gap: 14px;
            font-weight: 600;
            font-size: 14px;
            color: var(--paper);
            position: relative;
        }
        .profile > span {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(155deg, var(--sage), var(--moss));
            color: var(--moss-dark);
            font-family: var(--serif);
            font-weight: 700;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(0,0,0,.2);
            cursor: pointer;
            transition: transform 0.2s var(--ease);
        }
        .profile > span:hover {
            transform: scale(1.1);
        }
        .profile small {
            display: block;
            color: rgba(246,241,226,.6);
            font-weight: 400;
            font-size: 12px;
        }
        .profile .link {
            color: rgba(246,241,226,.8);
            transition: all 0.2s;
        }
        .profile .link:hover {
            color: var(--brass-light);
            text-decoration: underline;
        }

        /* ============ Main Layout ============ */
        main {
            max-width: 1280px;
            margin: auto;
            padding: 64px 32px 100px;
        }

        .eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            color: var(--brass);
            margin: 0 0 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
        }
        .eyebrow::before {
            content: '';
            width: 20px;
            height: 2px;
            background: var(--brass);
            border-radius: 2px;
        }

        /* ============ Enhanced Hero ============ */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 60px;
            gap: 32px;
            background: linear-gradient(135deg, var(--moss-dark) 0%, var(--moss) 50%, var(--moss) 100%);
            border-radius: 24px;
            padding: 56px;
            position: relative;
            overflow: hidden;
            color: var(--paper);
            box-shadow: var(--shadow-xl);
        }
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(224,171,91,.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(226,233,217,.1) 0%, transparent 50%);
            pointer-events: none;
        }
        .hero::after {
            content: '☘';
            position: absolute;
            right: 40px;
            top: 20px;
            font-size: 120px;
            color: rgba(255,255,255,.05);
            font-family: var(--serif);
            pointer-events: none;
            animation: float 6s ease-in-out infinite;
        }
        .hero .eyebrow {
            color: var(--brass-light);
        }
        .hero .eyebrow::before {
            background: var(--brass-light);
        }
        .hero h1 {
            font: 800 clamp(36px, 5vw, 64px) var(--serif);
            margin: 0;
            color: var(--white);
            line-height: 1.1;
        }
        .hero > div > p:last-child {
            color: rgba(246,241,226,.8);
            font-size: 17px;
            margin-top: 12px;
            max-width: 50ch;
            line-height: 1.6;
        }

        .hero-actions {
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .primary {
            border: 0;
            border-radius: 12px;
            background: linear-gradient(155deg, var(--brass-light), var(--brass));
            color: var(--moss-deeper);
            padding: 16px 28px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            font-family: var(--sans);
            box-shadow: 0 10px 28px rgba(184,134,58,.35);
            transition: all 0.3s var(--ease);
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }
        .primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.3), transparent);
            transition: left 0.5s;
        }
        .primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(184,134,58,.45);
            animation: glow 2s var(--ease) infinite;
        }
        .primary:hover::before {
            left: 100%;
        }
        .primary:active {
            transform: translateY(-1px);
        }

        .ghost {
            border: 2px solid rgba(246,241,226,.3);
            border-radius: 12px;
            background: rgba(255,255,255,.08);
            color: var(--paper);
            padding: 14px 24px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            font-family: var(--sans);
            transition: all 0.3s var(--ease);
            backdrop-filter: blur(5px);
        }
        .ghost:hover {
            background: rgba(255,255,255,.15);
            border-color: var(--brass-light);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,.15);
        }
        .ghost:active {
            transform: translateY(-1px);
        }

        /* ============ Enhanced Stats Grid ============ */
        .stats {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            margin-bottom: 64px;
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }
        .stat-card {
            padding: 28px 24px;
            text-decoration: none;
            color: inherit;
            border-right: 1px solid var(--line);
            position: relative;
            transition: background 0.3s var(--ease), transform 0.3s var(--ease);
            background: var(--card);
            --accent: var(--brass);
        }
        .stat-want_to_read { --accent: #b8863a; }
        .stat-reading { --accent: #2f5233; }
        .stat-finished { --accent: #4a715a; }
        .stat-paused { --accent: #a24b3f; }
        .stat-dnf { --accent: #6c7a67; }
        .stat-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: color-mix(in srgb, var(--accent) 16%, white);
            font-size: 16px;
            margin-bottom: 14px;
        }
        .stat-card:hover {
            background: color-mix(in srgb, var(--accent) 8%, var(--card));
            transform: translateY(-4px);
        }
        .stat-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: var(--accent);
            transition: width 0.3s var(--ease);
        }
        .stat-card:hover::before {
            width: 4px;
        }
        .stat-card:last-child {
            border: 0;
        }
        .stat-card.is-active {
            background: color-mix(in srgb, var(--accent) 10%, var(--card));
        }
        .stat-card.is-active::before {
            width: 4px;
        }
        .stat-card.is-active::after {
            content: '';
            position: absolute;
            top: 16px;
            right: 16px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--accent) 20%, transparent);
        }
        .stat-card.is-active strong {
            color: var(--accent);
        }
        .stat-card strong {
            font: 800 36px var(--serif);
            display: block;
            color: var(--moss-dark);
            line-height: 1;
            margin-bottom: 8px;
            transition: color 0.3s var(--ease);
        }
        .stat-card span {
            font-size: 13px;
            color: var(--muted);
            letter-spacing: 0.3px;
            font-weight: 600;
        }
        .stat-card .trend {
            font-size: 11px;
            color: var(--moss);
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* ============ Genre Tags Section ============ */
        .genre-cloud {
            display: flex;
            flex-wrap: nowrap;
            gap: 12px;
            padding: 24px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            margin-bottom: 56px;
            overflow-x: auto;
            scroll-snap-type: x proximity;
            scrollbar-width: thin;
            scrollbar-color: var(--moss) transparent;
        }
        .genre-cloud::after {
            content: "";
            flex: 0 0 1px;
        }
        .genre-cloud::-webkit-scrollbar {
            height: 8px;
        }
        .genre-cloud::-webkit-scrollbar-thumb {
            background: var(--moss);
            border-radius: 20px;
        }
        .genre-tag {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s var(--ease);
            border: 2px solid color-mix(in srgb, var(--genre-color), transparent 55%);
            background: color-mix(in srgb, var(--genre-color), white 86%);
            color: color-mix(in srgb, var(--genre-color), #17261b 40%);
            scroll-snap-align: start;
            text-decoration: none;
        }
        .genre-tag:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 20px rgba(0,0,0,.1);
        }
        .genre-tag.selected {
            background: var(--genre-color);
            border-color: var(--genre-color);
            color: white;
            box-shadow: 0 6px 18px color-mix(in srgb, var(--genre-color), transparent 55%);
        }
        .genre-tag .count {
            background: rgba(0,0,0,.1);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
        }

        /* ============ Section Headers ============ */
        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 28px;
        }
        .section-head h2, .modal-head h2 {
            font: 700 32px var(--serif);
            margin: 0;
            color: var(--moss-dark);
        }
        .section-head > span, .section-head > p {
            font-size: 14px;
            color: var(--muted);
            font-weight: 500;
        }
        .section-head-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .view-toggle {
            display: flex;
            background: var(--sage);
            border-radius: 12px;
            padding: 4px;
            gap: 4px;
        }
        .view-toggle button {
            border: 0;
            background: none;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
            cursor: pointer;
            transition: all 0.2s var(--ease);
            font-family: var(--sans);
        }
        .view-toggle button.active {
            background: var(--card);
            color: var(--moss-dark);
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
        }

        /* ============ Book Grid & Cards ============ */
        .book-grid, .trending-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 28px;
        }
        .book-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: transform 0.4s var(--ease), box-shadow 0.4s var(--ease);
            position: relative;
        }
        .book-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 18px;
            border: 1.5px solid var(--brass-light);
            opacity: 0;
            transition: opacity 0.4s var(--ease);
            pointer-events: none;
            z-index: 2;
        }
        .book-card:hover {
            transform: translateY(-12px) scale(1.015);
            box-shadow: var(--shadow-xl);
        }
        .book-card:hover::before {
            opacity: 0.55;
        }
        .cover {
            height: 260px;
            display: grid;
            place-items: center;
            color: white;
            position: relative;
            overflow: hidden;
            background: linear-gradient(155deg, var(--moss), var(--moss-dark));
        }
        .cover::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(255,255,255,.12), transparent 40%, rgba(0,0,0,.2));
            pointer-events: none;
        }
        .cover::after {
            content: '';
            position: absolute;
            top: 0;
            left: -150%;
            width: 55%;
            height: 100%;
            background: linear-gradient(115deg, transparent, rgba(255,255,255,.35), transparent);
            transform: skewX(-20deg);
            transition: left 0.7s var(--ease);
            pointer-events: none;
        }
        .cover-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.3px;
            color: #fff;
            background: rgba(15,29,19,.55);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255,255,255,.25);
            z-index: 1;
            transition: transform 0.3s var(--ease);
        }
        .book-card[data-status="want_to_read"] .cover-badge {
            background: rgba(47, 82, 108, .78);
        }
        .book-card[data-status="reading"] .cover-badge {
            background: rgba(44, 105, 67, .8);
        }
        .book-card[data-status="finished"] .cover-badge {
            background: rgba(139, 101, 30, .82);
        }
        .book-card[data-status="paused"] .cover-badge {
            background: rgba(143, 91, 30, .82);
        }
        .book-card[data-status="dnf"] .cover-badge {
            background: rgba(113, 48, 48, .82);
        }
        .cover-rating {
            position: absolute;
            top: 14px;
            right: 14px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            color: var(--moss-dark);
            background: rgba(255,253,247,.92);
            box-shadow: 0 2px 6px rgba(0,0,0,.18);
            z-index: 1;
            transition: transform 0.3s var(--ease);
        }
        .book-card:hover .cover-badge,
        .book-card:hover .cover-rating {
            transform: translateY(-2px);
        }
        .book-card:hover .cover::after {
            left: 150%;
        }
        .cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s var(--ease);
        }
        .book-card:hover .cover img {
            transform: scale(1.08);
        }
        .cover > span:not(.cover-badge):not(.cover-rating), .mini-cover {
            font: 700 72px var(--serif);
            opacity: 0.95;
        }
        .cover small {
            position: absolute;
            bottom: 24px;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            font-size: 11px;
            font-weight: 700;
            opacity: 0.9;
        }

        .tone-1 { background: linear-gradient(155deg, #4a715a, #31503b); }
        .tone-2 { background: linear-gradient(155deg, #8c4c3c, #6d372a); }
        .tone-3 { background: linear-gradient(155deg, #3f5f79, #2c4457); }
        .tone-4 { background: linear-gradient(155deg, #a17a35, #7d5c22); }
        .tone-5 { background: linear-gradient(155deg, #5f4f74, #453a5a); }
        .book-card:hover .tone-1 { box-shadow: 0 16px 30px -8px rgba(74,113,90,.55); }
        .book-card:hover .tone-2 { box-shadow: 0 16px 30px -8px rgba(140,76,60,.55); }
        .book-card:hover .tone-3 { box-shadow: 0 16px 30px -8px rgba(63,95,121,.55); }
        .book-card:hover .tone-4 { box-shadow: 0 16px 30px -8px rgba(161,122,53,.55); }
        .book-card:hover .tone-5 { box-shadow: 0 16px 30px -8px rgba(95,79,116,.55); }

        .book-body {
            padding: 22px;
        }
        .pill {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--moss);
            font-weight: 700;
            background: var(--sage);
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 10px;
        }
        .book-body .owner-count {
            background: var(--sage);
            padding: 4px 10px 4px 6px;
            border-radius: 999px;
            margin-top: 12px;
            width: max-content;
        }
        .genre-pills {
            display:flex;
            flex-wrap:wrap;
            gap:6px;
            margin-bottom:8px;
        }
        .genre-pills .pill {
            color:var(--genre-color);
            background:color-mix(in srgb, var(--genre-color) 12%, white);
            border:1px solid color-mix(in srgb, var(--genre-color) 28%, white);
        }
        .book-body h3, .recommend h3 {
            font: 700 20px var(--serif);
            margin: 8px 0 6px;
            color: var(--ink);
            line-height: 1.3;
        }
        .book-body h3 {
            transition: color 0.3s var(--ease);
        }
        .book-card:hover .book-body h3 {
            color: var(--moss);
        }
        .book-body p, .recommend p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }
        .stars {
            color: var(--brass);
            font-size: 14px;
            margin: 14px 0;
            letter-spacing: 1px;
        }

        /* ============ Cover Details Overlay ============ */
        .cover-details {
            position: absolute;
            right: 16px;
            bottom: 16px;
            padding: 10px 16px;
            border-radius: 10px;
            background: rgba(15,29,19,.88);
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(0,0,0,.25);
            opacity: 0;
            transform: translateY(6px);
            transition: all 0.3s var(--ease);
            backdrop-filter: blur(4px);
        }
        .book-card:hover .cover-details {
            opacity: 1;
            transform: translateY(0);
        }
        .cover-details:hover {
            background: rgba(15,29,19,1);
            text-decoration: underline;
        }

        /* ============ Trending Section ============ */
        .trending {
            margin-bottom: 64px;
        }
        .trending .book-grid {
            grid-template-columns: repeat(6, 1fr);
            gap: 20px;
        }
        .trending .book-card .cover {
            height: 200px;
        }
        .trending .book-card .book-body {
            padding: 16px;
        }
        .trending .book-card:hover {
            transform: translateY(-8px) scale(1.02);
        }

        /* ============ Discovery Section ============ */
        .discovery {
            margin-top: 72px;
            background: linear-gradient(155deg, var(--sage), #d8e3d1);
            border-radius: 20px;
            padding: 44px;
            box-shadow: var(--shadow-md);
        }
        .discovery .book-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
        }
        .discovery .book-card {
            background: var(--card);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .discovery .cover {
            height: 260px;
            background: var(--sage);
        }
        .discovery .cover img {
            object-fit: contain;
        }
        .discovery .book-body {
            display: flex;
            flex: 1;
            flex-direction: column;
        }
        .card-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid var(--line);
        }
        .card-actions form {
            margin: 0;
        }
        .card-actions .link {
            font-size: 13px;
            text-decoration: none;
            white-space: nowrap;
        }

        /* ============ Recommendations Section ============ */
        .recommend {
            margin-top: 72px;
            background: linear-gradient(155deg, var(--sage), #d8e3d1);
            border-radius: 20px;
            padding: 44px;
            box-shadow: var(--shadow-md);
        }
        .recommend-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }
        .recommend article {
            display: flex;
            gap: 18px;
            background: var(--card);
            padding: 18px;
            border-radius: 14px;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s var(--ease);
        }
        .recommend article:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-md);
        }
        .mini-cover {
            width: 82px;
            min-width: 82px;
            height: 118px;
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 32px;
            border-radius: 8px;
            box-shadow: var(--shadow-sm);
        }
        .recommend article span {
            font-size: 11px;
            color: var(--brass);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 4px;
            display: block;
        }

        /* ============ Reader Discovery ============ */
        .reader-community { margin: 64px 0; }
        .reader-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .reader-card { padding: 20px; background: var(--card); border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow-sm); }
        .reader-card-top { display: flex; align-items: center; justify-content: space-between; gap: 14px; }
        .reader-identity { display: flex; align-items: center; gap: 12px; min-width: 0; color: var(--ink); text-decoration: none; }
        .reader-identity:hover strong { color: var(--moss); text-decoration: underline; }
        .reader-identity > span:last-child { display: grid; gap: 3px; min-width: 0; }
        .reader-identity strong { font: 700 19px var(--serif); }
        .reader-identity small { color: var(--muted); font-size: 12px; }
        .reader-avatar { display: grid; place-items: center; width: 50px; height: 50px; min-width: 50px; border-radius: 50%; background: linear-gradient(145deg, var(--moss), var(--moss-dark)); color: var(--paper); font: 700 21px var(--serif); }
        .reader-card form { margin: 0; }
        .reader-books { display: flex; gap: 9px; margin: 18px 0 14px; }
        .reader-books a { width: 54px; height: 76px; display: grid; place-items: center; overflow: hidden; border-radius: 6px; background: var(--moss); color: white; text-decoration: none; font: 700 22px var(--serif); box-shadow: var(--shadow-sm); }
        .reader-books img { width: 100%; height: 100%; object-fit: cover; }
        .secondary { border: 1px solid var(--moss); border-radius: 10px; background: var(--sage); color: var(--moss-dark); padding: 10px 16px; font-weight: 700; cursor: pointer; font-family: var(--sans); }

        /* ============ Notices ============ */
        .notice {
            background: #dcebdd;
            color: #245537;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            border: 1px solid #c3ddc6;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .notice::before {
            content: '✓';
            font-size: 20px;
            font-weight: 700;
        }
        .notice.error {
            background: #f6dedd;
            color: #8c3737;
            border-color: #e6bfbd;
        }
        .notice.error::before {
            content: '⚠';
        }
        .empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 80px;
            background: linear-gradient(135deg, rgba(255,253,247,.96), rgba(226,233,217,.95));
            border: 2px dashed #cdc5a4;
            border-radius: 24px;
            box-shadow: var(--shadow-sm);
        }
        .empty span {
            font-size: 56px;
            color: var(--brass);
            margin-bottom: 16px;
            display: block;
        }
        .empty h3 {
            font: 700 28px var(--serif);
            margin: 0 0 12px;
            color: var(--moss-dark);
        }
        .empty p {
            color: var(--muted);
            max-width: 520px;
            margin: 0 auto 24px;
            line-height: 1.7;
        }
        .empty-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }
        /* Make buttons readable on the light empty background */
        .empty-actions .primary {
            padding: 14px 26px;
            border-radius: 12px;
            font-size: 15px;
            box-shadow: 0 12px 30px rgba(24,42,28,.12);
            background: linear-gradient(155deg, var(--brass-light), var(--brass));
            color: var(--moss-deeper);
            border: 0;
        }
        .empty-actions .primary:focus-visible {
            outline: 3px solid color-mix(in srgb, var(--brass) 20%, white);
            outline-offset: 3px;
        }
        .empty-actions .ghost {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            padding: 12px 22px;
            border-radius: 12px;
            background: var(--white);
            color: var(--moss-dark);
            border: 1px solid var(--line);
            box-shadow: 0 6px 18px rgba(0,0,0,.06);
            font-weight: 700;
        }
        .empty-actions .ghost:hover {
            background: color-mix(in srgb, var(--white) 90%, var(--sage) 10%);
            border-color: var(--moss);
        }
        .empty-actions .ghost:focus-visible {
            outline: 3px solid rgba(47,82,51,.14);
            outline-offset: 3px;
        }
        .empty-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            max-width: 720px;
            margin: 0 auto;
        }
        .empty-step {
            background: rgba(255,255,255,.7);
            border: 1px solid rgba(47,82,51,.12);
            border-radius: 14px;
            padding: 14px;
            text-align: left;
            color: var(--moss-dark);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.6);
        }
        .empty-step strong {
            display: block;
            color: var(--brass);
            margin-bottom: 4px;
        }
        .welcome-tour {
            margin: 28px auto 0;
            max-width: 760px;
            background: rgba(255,255,255,.78);
            border: 1px solid rgba(47,82,51,.12);
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: var(--shadow-sm);
            text-align: left;
            opacity: 0;
            transform: translateY(8px);
        }
        .welcome-tour.is-visible {
            animation: welcomeTourIn 0.35s var(--ease) forwards;
        }
        @keyframes welcomeTourIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .welcome-tour-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 12px;
        }
        .welcome-tour h3 {
            margin: 0;
            font: 700 20px var(--serif);
            color: var(--moss-dark);
        }
        .welcome-tour p {
            margin: 0 0 14px;
            color: var(--muted);
            line-height: 1.6;
        }
        .tour-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 10px;
        }
        .tour-step {
            border-radius: 12px;
            padding: 12px;
            background: rgba(47,82,51,.05);
            border: 1px solid rgba(47,82,51,.08);
        }
        .tour-step strong {
            display: block;
            margin-bottom: 6px;
            color: var(--moss-dark);
            font-size: 13px;
        }
        .tour-step span {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.5;
        }
        .tour-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px;
        }
        .tour-dismiss {
            border: 0;
            background: none;
            color: var(--moss);
            font-weight: 700;
            cursor: pointer;
            padding: 8px 12px;
        }
        .tour-dismiss:hover {
            color: var(--brass);
        }
        .modal-steps {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .modal-step {
            border-radius: 999px;
            padding: 6px 10px;
            background: rgba(47,82,51,.08);
            color: var(--moss-dark);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .02em;
            text-transform: uppercase;
        }
        .field-help {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
            font-weight: 500;
        }

        /* ============ Modal Styling ============ */
        dialog {
            border: 0;
            border-radius: 20px;
            padding: 40px;
            width: min(600px, calc(100% - 32px));
            box-shadow: 0 40px 100px rgba(15,29,19,.5);
            animation: pop 0.35s var(--ease);
            max-height: 90vh;
            overflow-y: auto;
        }
        @keyframes pop {
            from { opacity: 0; transform: scale(0.94) translateY(8px); }
            to { opacity: 1; transform: none; }
        }
        dialog::backdrop {
            background: rgba(15,29,19,.6);
            backdrop-filter: blur(4px);
        }
        .modal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .modal-head button {
            border: 0;
            background: none;
            font-size: 32px;
            cursor: pointer;
            color: var(--muted);
            line-height: 1;
            transition: all 0.2s var(--ease);
        }
        .modal-head button:hover {
            color: var(--clay);
            transform: rotate(90deg) scale(1.1);
        }
        dialog > p {
            color: var(--muted);
            font-size: 15px;
            margin-bottom: 28px;
        }

        dialog label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin: 18px 0 8px;
            color: var(--moss-dark);
        }
        dialog input, dialog select {
            display: block;
            width: 100%;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            font-family: var(--sans);
            background: var(--paper);
            font-size: 15px;
            transition: all 0.2s var(--ease);
        }
        dialog input:focus, dialog select:focus {
            outline: none;
            border-color: var(--moss);
            box-shadow: 0 0 0 4px rgba(47,82,51,.12);
            background: var(--white);
        }
        dialog .two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        dialog .wide {
            width: 100%;
            margin-top: 18px;
        }

        /* ============ Link & Button Styles ============ */
        .link {
            border: 0;
            background: none;
            color: var(--moss);
            font-weight: 700;
            padding: 8px 0;
            cursor: pointer;
            font-family: var(--sans);
            font-size: 13px;
            transition: color 0.2s;
        }
        .link:hover {
            color: var(--brass);
        }
        .danger {
            color: var(--clay);
        }
        .danger:hover {
            color: #8b2f2f;
        }

        /* ============ Details Section in Card ============ */
        details {
            border-top: 1px solid var(--line);
            padding-top: 14px;
            margin-top: 14px;
        }
        summary {
            cursor: pointer;
            font-size: 12px;
            color: var(--moss);
            font-weight: 700;
            list-style: none;
            position: relative;
            padding-left: 18px;
            transition: color 0.2s;
        }
        summary:hover {
            color: var(--brass);
        }
        summary::before {
            content: '▸';
            position: absolute;
            left: 0;
            transition: transform 0.2s;
        }
        details[open] summary::before {
            transform: rotate(90deg);
        }
        details select, details textarea {
            width: 100%;
            margin-top: 10px;
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            font-family: var(--sans);
            background: var(--paper);
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        details select:focus, details textarea:focus {
            outline: none;
            border-color: var(--moss);
            box-shadow: 0 0 0 3px rgba(47,82,51,.12);
        }
        details textarea {
            height: 70px;
            resize: vertical;
        }
        .small {
            padding: 10px 16px;
            margin-top: 10px;
            box-shadow: none;
        }

        /* ============ Progress Bar ============ */
        .progress-bar {
            width: 100%;
            height: 7px;
            background: var(--sage);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 10px;
            box-shadow: inset 0 1px 2px rgba(0,0,0,.08);
        }
        .progress-bar .fill {
            height: 100%;
            background: linear-gradient(90deg, var(--moss), var(--brass), var(--brass-light));
            background-size: 200% 100%;
            border-radius: 6px;
            transition: width 0.6s var(--ease);
            animation: shimmer 2.5s linear infinite;
        }
        .progress-label {
            font-size: 12px;
            color: var(--muted);
            margin: 8px 0 0 !important;
        }

        /* ============ Shelf View ============ */
        .book-grid.shelf-view {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            overflow-x: auto;
            padding: 14px 14px 28px;
            border-bottom: 14px solid var(--brass);
            border-radius: 8px 8px 4px 4px;
            background: linear-gradient(180deg, transparent 88%, rgba(184,134,58,.15) 88%);
            animation: none;
        }
        .book-grid.shelf-view .book-card {
            flex: 0 0 62px;
            width: 62px;
            height: 280px;
            display: block;
            position: relative;
            border-radius: 6px 6px 3px 3px;
            animation: none !important;
            transition: transform 0.4s var(--ease), box-shadow 0.4s var(--ease);
        }
        .book-grid.shelf-view .book-card:hover {
            transform: translateY(-28px) rotate(-2deg);
            box-shadow: var(--shadow-xl);
            z-index: 10;
        }
        .spine-link {
            display: none;
        }
        .book-grid.shelf-view .cover, .book-grid.shelf-view .book-body {
            display: none;
        }
        .book-grid.shelf-view .spine-link {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            padding: 14px 20px;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            overflow: hidden;
            color: var(--white);
            font: 600 15px var(--serif);
            letter-spacing: 0.5px;
            text-decoration: none;
            text-shadow: 0 1px 3px rgba(0,0,0,.4);
        }
        .book-grid.shelf-view .spine-link::after {
            content: '';
            position: absolute;
            inset: 10px 6px;
            border-left: 1px solid rgba(255,255,255,.3);
            border-right: 1px solid rgba(0,0,0,.25);
        }

        /* ============ Reading Stats Widget ============ */
        .reading-stats-widget {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 56px;
            box-shadow: var(--shadow-sm);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }
        .stat-item {
            text-align: center;
            padding: 20px;
            background: var(--sage);
            border-radius: 12px;
            transition: transform 0.3s var(--ease);
        }
        .stat-item:hover {
            transform: translateY(-4px);
        }
        .stat-item .value {
            font: 800 42px var(--serif);
            color: var(--moss-dark);
            line-height: 1;
        }
        .stat-item .label {
            font-size: 12px;
            color: var(--muted);
            margin-top: 8px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ============ Responsive ============ */
        @media (max-width: 1024px) {
            .book-grid, .trending-grid, .discovery .book-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
            .stats a:nth-child(2) {
                border-right: 0;
            }
        }
        @media (max-width: 768px) {
            .reader-grid { grid-template-columns: 1fr; }
            main {
                padding: 48px 20px 80px;
            }
            .topbar {
                gap: 16px;
                padding: 0 20px;
                height: 70px;
            }
            .brand {
                font-size: 0;
            }
            .brand span {
                font-size: 24px;
                margin-right: 0;
                width: 44px;
                height: 44px;
            }
            .hero {
                align-items: start;
                gap: 24px;
                flex-direction: column;
                padding: 40px 28px;
            }
            .book-grid, .trending-grid, .discovery .book-grid, .recommend-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .trending .book-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .stats a {
                padding: 20px;
            }
            .recommend {
                padding: 28px;
            }
            .discovery {
                padding: 28px;
            }
            .two {
                grid-template-columns: 1fr;
            }
            .section-head {
                flex-wrap: wrap;
                gap: 12px;
            }
            .section-head-right {
                width: 100%;
                justify-content: space-between;
            }
        }
        @media (max-width: 480px) {
            .book-grid, .trending-grid, .discovery .book-grid, .recommend-grid, .trending .book-grid {
                grid-template-columns: 1fr;
            }
            .search {
                display: none;
            }
            .stats {
                grid-template-columns: 1fr;
            }
            .stats a {
                border-right: 0;
                border-bottom: 1px solid var(--line);
            }
            .stats a:last-child {
                border-bottom: 0;
            }
            .hero h1 {
                font-size: 36px;
            }
            .hero-actions {
                width: 100%;
            }
            .hero-actions button {
                flex: 1;
            }
            .card-actions {
                align-items: flex-start;
                flex-direction: column;
            }
            .book-grid.shelf-view {
                justify-content: center;
            }
        }

        /* ============ Accessibility ============ */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0,0,0,0);
            white-space: nowrap;
            border: 0;
        }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 2px solid var(--brass);
            outline-offset: 2px;
        }

        /* ============ Hidden utility ============ */
        [hidden] {
            display: none !important;
        }

        /* ============ Surprise-me highlight ============ */
        @keyframes surprise-pulse {
            0%, 100% {
                box-shadow: var(--shadow-sm);
                border-color: var(--line);
            }
            50% {
                box-shadow: 0 0 0 8px rgba(184,134,58,.3), var(--shadow-lg);
                border-color: var(--brass);
            }
        }
        .surprise-pick {
            animation: surprise-pulse 1.2s var(--ease) 2;
        }

        /* ============ Rating Picker ============ */
        .rating-field {
            border: 0;
            padding: 0;
            margin: 10px 0 0;
            min-width: 0;
        }
        .rating-field legend {
            font-size: 11px;
            color: var(--muted);
            padding: 0;
        }
        .star-picker {
            direction: rtl;
            display: inline-flex;
            gap: 3px;
            margin-top: 10px;
            font-size: 24px;
            justify-content: flex-end;
        }
        .star-picker input, .clear-rating-input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .star-picker label {
            color: var(--line);
            cursor: pointer;
            transition: all 0.15s;
            line-height: 1;
        }
        .star-picker label:hover, .star-picker label:hover ~ label, .star-picker input:checked ~ label {
            color: var(--brass);
            transform: scale(1.1);
        }
        .star-picker input:focus-visible + label {
            outline: 2px solid var(--brass);
            outline-offset: 2px;
        }
        .clear-rating {
            display: inline-block;
            margin-left: 10px;
            color: var(--muted);
            font-size: 11px;
            cursor: pointer;
            text-decoration: underline;
        }
        .clear-rating-input:checked + .clear-rating {
            color: var(--moss);
            font-weight: 700;
        }

        /* ============ Metadata Lookup ============ */
        .lookup-status {
            display: block;
            color: var(--muted);
            font-weight: 400;
            margin-top: 6px;
            min-height: 16px;
            font-size: 13px;
        }
        .book-match select {
            background: var(--white);
            border-color: var(--moss);
        }
        .metadata-preview {
            display: flex;
            align-items: center;
            gap: 14px;
            background: var(--sage);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 14px;
            margin: 16px 0;
        }
        .metadata-preview img {
            width: 48px;
            height: 68px;
            object-fit: cover;
            border-radius: 6px;
            box-shadow: var(--shadow-sm);
        }
        .metadata-preview strong, .metadata-preview span {
            display: block;
        }
        .metadata-preview strong {
            font-size: 15px;
            color: var(--moss-dark);
            margin-bottom: 4px;
        }
        .metadata-preview span {
            color: var(--muted);
            font-size: 13px;
        }

        /* ============ Additional Wow Features ============ */
        .wow-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: linear-gradient(135deg, var(--brass-light), var(--brass));
            color: var(--moss-deeper);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 4px 12px rgba(184,134,58,.3);
            animation: pulse 2s var(--ease) infinite;
        }

        .mood-indicator {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: var(--sage);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: var(--moss-dark);
            margin-top: 8px;
        }

        .theme-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 12px;
        }
        .theme-tag {
            font-size: 10px;
            background: rgba(184,134,58,.1);
            color: var(--brass);
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>

<!-- Enhanced Topbar -->
<header class="topbar">
    <a class="brand" href="{{ route('library.index') }}"><span>𝓛</span> Leaf</a>
    <form class="search" method="get" action="{{ route('books.search') }}">
        <input name="q" value="{{ request('q') }}" placeholder="🔍 Search books by title, author, or genre...">
        <button>Search</button>
    </form>
    <div class="profile">
        <a href="{{ route('profile.show', $reader) }}" style="text-decoration:none"><span>{{ strtoupper(substr($reader->name, 0, 1)) }}</span></a>
        <div>
            <a href="{{ route('profile.show', $reader) }}" style="color:inherit;text-decoration:none">{{ $reader->name }}</a>
            <small><a href="{{ route('profile.edit') }}" style="color:inherit;text-decoration:none">Profile settings</a></small>
        </div>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="link">Sign out</button>
        </form>
    </div>
</header>

<!-- Main Content -->
<main>
    @if(session('success'))
        <div class="notice">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="notice error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif

    <!-- Enhanced Hero Section -->
    <section class="hero">
        <div>
            <p class="eyebrow">YOUR READING SPACE</p>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', $reader->name)[0] }}.</h1>
            <p>Keep the stories you love close, discover new worlds, and let AI-powered recommendations guide your next adventure.</p>
            
            <div class="hero-actions">
                <button class="ghost" data-surprise-me type="button">🎲 Surprise me</button>
                <button class="primary" data-open-modal>+ Add a book</button>
            </div>
        </div>
    </section>

    @if(isset($trending) && $trending->isNotEmpty())
        <!-- Trending Section -->
        <section class="trending">
            <div class="section-head">
                <div>
                    <p class="eyebrow">🔥 TRENDING</p>
                    <h2>Popular in the community</h2>
                </div>
            </div>
            <div class="trending-grid">
                @foreach($trending as $book)
                    <article class="book-card">
                        <div class="cover tone-{{ ($book->id % 5) + 1 }}">
                            @if($book->cover_url)
                                <img src="{{ $book->cover_url }}" alt="{{ $book->title }}">
                            @else
                                <span>{{ strtoupper(substr($book->title, 0, 1)) }}</span>
                                <small>{{ $book->genre ?: 'Book' }}</small>
                            @endif
                            <a class="cover-details" href="{{ route('books.show', $book) }}">View details</a>
                        </div>
                        <div class="book-body">
                            <h3>{{ $book->title }}</h3>
                            <p>{{ $book->author ?: 'Unknown author' }}</p>
                            <x-owner-count :count="$book->owners_count" />
                            <a href="{{ route('books.show', $book) }}" class="link">View details →</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($relatedReaders->isNotEmpty())
        <section class="reader-community" aria-labelledby="related-readers-heading">
            <div class="section-head">
                <div>
                    <p class="eyebrow">YOUR READING CIRCLE</p>
                    <h2 id="related-readers-heading">Readers with tastes like yours</h2>
                </div>
                <p>Explore their shelves and follow people who inspire your next read.</p>
            </div>
            <div class="reader-grid">
                @foreach($relatedReaders as $relatedReader)
                    <article class="reader-card reader-card-home">
                        <div class="reader-card-top">
                            <a class="reader-identity" href="{{ route('profile.show', $relatedReader) }}">
                                <span class="reader-avatar" aria-hidden="true">{{ strtoupper(substr($relatedReader->name, 0, 1)) }}</span>
                                <span>
                                    <strong>{{ $relatedReader->name }}</strong>
                                    <small>{{ $relatedReader->shared_books_count ? $relatedReader->shared_books_count . ' shared ' . Str::plural('book', $relatedReader->shared_books_count) : $relatedReader->books_count . ' books on their shelf' }}</small>
                                </span>
                            </a>
                            <form method="post" action="{{ route($followingIds->contains($relatedReader->id) ? 'profile.unfollow' : 'profile.follow', $relatedReader) }}">
                                @csrf
                                <button class="{{ $followingIds->contains($relatedReader->id) ? 'secondary' : 'primary' }} small">{{ $followingIds->contains($relatedReader->id) ? 'Following' : 'Follow' }}</button>
                            </form>
                        </div>
                        <div class="reader-books">
                            @foreach($relatedReader->books as $readerBook)
                                <a href="{{ route('books.show', $readerBook) }}" title="{{ $readerBook->title }}">
                                    @if($readerBook->cover_url)<img src="{{ $readerBook->cover_url }}" alt="Cover of {{ $readerBook->title }}">@else<span>{{ strtoupper(substr($readerBook->title, 0, 1)) }}</span>@endif
                                </a>
                            @endforeach
                        </div>
                        <a class="link" href="{{ route('profile.show', $relatedReader) }}">View {{ $relatedReader->name }}'s shelf â†’</a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Enhanced Stats Section -->
    <section class="stats">
        <a class="stat-card {{ !request('status') ? 'is-active' : '' }}" href="{{ route('library.index') }}">
            <span class="stat-icon" aria-hidden="true">📚</span>
            <strong>{{ $counts->sum() }}</strong><span>All books</span>
            @if($counts->sum() > 0)<div class="trend">↑ Growing</div>@endif
        </a>
        <a class="stat-card stat-want_to_read {{ request('status') === 'want_to_read' ? 'is-active' : '' }}" href="?status=want_to_read">
            <span class="stat-icon" aria-hidden="true">🔖</span>
            <strong>{{ $counts['want_to_read'] ?? 0 }}</strong>
            <span>Want to Read</span>
            @if(($counts['want_to_read'] ?? 0) > 0)<div class="trend">⚡ Planned</div>@endif
        </a>
        <a class="stat-card stat-reading {{ request('status') === 'reading' ? 'is-active' : '' }}" href="?status=reading">
            <span class="stat-icon" aria-hidden="true">📖</span>
            <strong>{{ $counts['reading'] ?? 0 }}</strong>
            <span>Currently Reading</span>
            @if(($counts['reading'] ?? 0) > 0)<div class="trend">↓ Active</div>@endif
        </a>
        <a class="stat-card stat-finished {{ request('status') === 'finished' ? 'is-active' : '' }}" href="?status=finished">
            <span class="stat-icon" aria-hidden="true">✅</span>
            <strong>{{ $counts['finished'] ?? 0 }}</strong>
            <span>Finished</span>
            @if(($counts['finished'] ?? 0) > 0)<div class="trend">✓ Completed</div>@endif
        </a>
        <a class="stat-card stat-paused {{ request('status') === 'paused' ? 'is-active' : '' }}" href="?status=paused">
            <span class="stat-icon" aria-hidden="true">⏸️</span>
            <strong>{{ $counts['paused'] ?? 0 }}</strong>
            <span>Paused</span>
        </a>
        <a class="stat-card stat-dnf {{ request('status') === 'dnf' ? 'is-active' : '' }}" href="?status=dnf">
            <span class="stat-icon" aria-hidden="true">✕</span>
            <strong>{{ $counts['dnf'] ?? 0 }}</strong>
            <span>DNF</span>
        </a>
    </section>

    @if($genres->isNotEmpty())
        <section aria-labelledby="genre-cloud-heading">
            <div class="section-head">
                <div>
                    <p class="eyebrow">EXPLORE BY GENRE</p>
                    <h2 id="genre-cloud-heading">Find your next world in here…</h2>
                </div>
                <p>Select a bubble to filter your collection.</p>
            </div>
            <div class="genre-cloud" aria-label="Filter your collection by genre">
                <a
                    class="genre-tag {{ $activeGenre ? '' : 'selected' }}"
                    href="{{ route('library.index', array_filter(['status' => request('status')])) }}#collection"
                    style="--genre-color: var(--moss)"
                    @if(!$activeGenre) aria-current="true" @endif
                >
                    <span aria-hidden="true">✦</span>
                    All genres
                </a>
                @foreach($genres as $genre)
                    <a
                        class="genre-tag {{ $activeGenre?->is($genre) ? 'selected' : '' }}"
                        href="{{ route('library.index', array_filter(['status' => request('status'), 'genre' => $genre->slug])) }}#collection"
                        style="--genre-color: {{ $genre->color }}"
                        aria-label="Show {{ $genre->name }} books in your collection"
                        @if($activeGenre?->is($genre)) aria-current="true" @endif
                    >
                        <span aria-hidden="true">{{ $genre->icon }}</span>
                        {{ $genre->name }}
                        @if($genre->books_count > 0)
                            <span class="count">{{ $genre->books_count }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- My Collection Section -->
    <section id="collection">
        <div class="section-head">
            <div>
                <p class="eyebrow">📚 MY COLLECTION</p>
                <h2>
                    @if($activeGenre)
                        {{ $activeGenre->name }} books
                    @else
                        {{ request('status') ? (\App\Models\Book::STATUSES[request('status')] ?? ucfirst(request('status'))) : 'Your library' }}
                    @endif
                </h2>
            </div>
            <div class="section-head-right">
                <span>{{ $books->count() }} {{ Str::plural('book', $books->count()) }}</span>
                @if(request('status') || $activeGenre)
                    <a class="link" href="{{ route('library.index') }}#collection">Clear filters</a>
                @endif
                <div class="view-toggle" role="group" aria-label="Switch collection view">
                    <button type="button" class="active" data-view-btn="grid">▦ Grid</button>
                    <button type="button" data-view-btn="shelf">📚 Shelf</button>
                </div>
            </div>
        </div>

        <div class="book-grid" data-collection-grid>
            @forelse($books as $book)
                <article id="book-{{ $book->id }}" class="book-card tone-{{ ($book->id % 5) + 1 }}" data-status="{{ $book->pivot->status }}">
                    <div class="cover tone-{{ ($book->id % 5) + 1 }}">
                        @if($book->cover_url)
                            <img src="{{ $book->cover_url }}" alt="{{ $book->title }}">
                        @else
                            <span>{{ strtoupper(substr($book->title, 0, 1)) }}</span>
                            <small>{{ $book->genre ?: 'Book' }}</small>
                        @endif
                        <span class="cover-badge">{{ \App\Models\Book::STATUSES[$book->pivot->status] ?? ucfirst($book->pivot->status) }}</span>
                        @if($book->pivot->rating)
                            <span class="cover-rating">★ {{ number_format($book->pivot->rating, 1) }}</span>
                        @endif
                        <a class="cover-details" href="{{ route('books.show', $book) }}">View details</a>
                    </div>
                    <a class="spine-link" href="{{ route('books.show', $book) }}" aria-label="Open {{ $book->title }}">
                        {{ $book->title }}
                    </a>
                    <div class="book-body">
                        <h3>{{ $book->title }}</h3>
                        <p>{{ $book->author ?: 'Unknown author' }}</p>
                        <x-owner-count :count="$book->owners_count" />
                        
                        @if(in_array($book->pivot->status, ['reading', 'paused'], true) && $book->page_count)
                            <div class="progress-bar">
                                <div class="fill" style="width:{{ $book->reading_progress ?? 0 }}%"></div>
                            </div>
                            <p class="progress-label">{{ $book->pivot->current_page ?? 0 }} of {{ $book->page_count }} pages · {{ $book->reading_progress ?? 0 }}%</p>
                        @endif

                        @if($book->pivot->rating)
                            <div class="stars">
                                {{ str_repeat('★', $book->pivot->rating).str_repeat('☆', 5-$book->pivot->rating) }}
                                <span style="color:var(--muted);font-size:12px;margin-left:8px;">{{ $book->pivot->rating }}/5</span>
                            </div>
                        @else
                            <div class="stars" style="color:var(--muted);">Not rated yet</div>
                        @endif

                        @if($book->pivot->finished_at && $reader->is(Auth::user()))
                            <details>
                                <summary>{{ $book->pivot->rating ? 'Change rating' : 'Rate this book' }}</summary>
                                <form method="post" action="{{ route('books.rate', $book) }}">
                                    @csrf
                                    @method('PATCH')
                                    <fieldset class="rating-field">
                                        <div class="star-picker">
                                            @for($n = 5; $n >= 1; $n--)
                                                <input type="radio" name="rating" value="{{ $n }}" id="rate-{{ $book->id }}-{{ $n }}" @checked((int) $book->pivot->rating === $n) onchange="this.form.submit()">
                                                <label for="rate-{{ $book->id }}-{{ $n }}"><span class="sr-only">{{ $n }} stars</span>★</label>
                                            @endfor
                                        </div>
                                    </fieldset>
                                </form>
                            </details>
                        @endif
                        <a href="{{ route('books.show', $book) }}" class="details-button">View details →</a>

                        <details>
                            <summary>Edit details</summary>
                            <form method="post" action="{{ route('books.update', $book) }}">
                                @csrf @method('PATCH')
                                <select name="status">
                                    @foreach(\App\Models\Book::STATUSES as $s => $label)
                                        <option value="{{ $s }}" @selected($book->pivot->status===$s)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <fieldset class="rating-field">
                                    <legend>Your rating</legend>
                                    <div class="star-picker">
                                        @for($n = 5; $n >= 1; $n--)
                                            <input type="radio" name="rating" value="{{ $n }}" id="rating-{{ $book->id }}-{{ $n }}" @checked($book->pivot->rating === $n)>
                                            <label for="rating-{{ $book->id }}-{{ $n }}"><span class="sr-only">{{ $n }} stars</span>★</label>
                                        @endfor
                                    </div>
                                    <input class="clear-rating-input" type="radio" name="rating" value="" id="rating-{{ $book->id }}-0" @checked(!$book->pivot->rating)>
                                    <label class="clear-rating" for="rating-{{ $book->id }}-0">Clear rating</label>
                                </fieldset>
                                @if($book->page_count)
                                    <label data-reading-fields @if(!in_array($book->pivot->status, ['reading', 'paused'], true)) hidden @endif>Current page
                                        <input type="number" name="current_page" value="{{ $book->pivot->current_page }}" min="0" max="{{ $book->page_count }}" placeholder="Current page">
                                    </label>
                                @endif
                                <textarea name="notes" placeholder="Your notes…">{{ $book->pivot->notes }}</textarea>
                                <button class="primary small">Save</button>
                            </form>
                            <form method="post" action="{{ route('books.destroy', $book) }}">
                                @csrf @method('DELETE')
                                <button class="link danger">Remove from library</button>
                            </form>
                        </details>
                    </div>
                </article>
            @empty
                <div class="empty">
                    <span>📖</span>
                    <h3>Start your first book</h3>
                    <p>Add a book in seconds, then build a library that fits your mood, your shelves, and the stories you want to remember.</p>
                    <div class="empty-actions">
                        <button class="primary" data-open-modal>+ Add your first book</button>
                        <a class="ghost" href="{{ route('books.search') }}?q=fiction">Search for books</a>
                    </div>
                    <section class="welcome-tour is-visible" aria-label="Welcome tour" data-welcome-tour>
                        <div class="welcome-tour-header">
                            <h3>Welcome to Leaf</h3>
                            <span class="pill">New here?</span>
                        </div>
                        <p>Start with one book, then let Leaf guide you through your shelves, reading goals, and recommendations.</p>
                        <div class="tour-steps">
                            <div class="tour-step"><strong>Add a book</strong><span>Drop in a title or author and save it to a shelf.</span></div>
                            <div class="tour-step"><strong>Build a shelf</strong><span>Switch between want to read, reading, finished, paused, and DNF in a tap.</span></div>
                            <div class="tour-step"><strong>Discover more</strong><span>Use recommendations to find your next great read.</span></div>
                        </div>
                        <div class="tour-actions">
                            <button class="tour-dismiss" type="button" data-dismiss-tour>Skip tour</button>
                            <button class="primary small" type="button" data-open-modal>Start adding books</button>
                        </div>
                    </section>
                    <div class="empty-steps">
                        <div class="empty-step"><strong>1. Add</strong>Start with a title, author, or ISBN.</div>
                        <div class="empty-step"><strong>2. Organize</strong>Choose want to read, reading, finished, paused, or DNF.</div>
                        <div class="empty-step"><strong>3. Grow</strong>Keep coming back as your taste evolves.</div>
                    </div>
                </div>
            @endforelse
        </div>
    </section>

    @if($discoverRecommendations->isNotEmpty())
        <!-- Discovery Section -->
        <section class="discovery">
            <div class="section-head">
                <div>
                    <p class="eyebrow">✨ INSPIRED BY YOUR SHELF</p>
                    <h2>Books you may enjoy</h2>
                </div>
                <p>Based on the genres and authors in your library, powered by smart recommendations</p>
            </div>
            <div class="book-grid">
                @foreach($discoverRecommendations as $suggestion)
                    <article class="book-card">
                        <div class="cover tone-{{ ($loop->index % 5) + 1 }}">
                            @if($suggestion['cover_url'])
                                <img src="{{ $suggestion['cover_url'] }}" alt="{{ $suggestion['title'] }}">
                            @else
                                <span>{{ strtoupper(substr($suggestion['title'], 0, 1)) }}</span>
                                <small>{{ $suggestion['genre'] ?: 'Book' }}</small>
                            @endif
                            <a class="cover-details" href="{{ route('discover.show', $suggestion['google_books_id']) }}">View details</a>
                        </div>
                        <div class="book-body">
                            @if(!empty($suggestion['genres']))
                                <div class="genre-pills">
                                    @foreach($suggestion['genres'] as $genre)
                                        <span class="pill" style="--genre-color:{{ \App\Models\Genre::colorForName($genre) }}">{{ $genre }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <h3>{{ $suggestion['title'] }}</h3>
                            <p>{{ $suggestion['author'] ?: 'Unknown author' }}</p>
                            <div class="card-actions">
                                <a class="link" href="{{ route('discover.show', $suggestion['google_books_id']) }}">View details →</a>
                                <form method="post" action="{{ route('books.import') }}">
                                    @csrf
                                    <input type="hidden" name="google_books_id" value="{{ $suggestion['google_books_id'] }}">
                                    <input type="hidden" name="status" value="want_to_read">
                                    <button class="link">+ Add to Want to Read</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($recommendations->isNotEmpty())
        <!-- Personalized Recommendations -->
        <section class="recommend">
            <div class="section-head">
                <div>
                    <p class="eyebrow">🎯 PICKED FOR YOU</p>
                    <h2>Your next good read</h2>
                </div>
                <p>Curated based on genres you've enjoyed, your reading patterns, and community trends</p>
            </div>
            <div class="recommend-grid">
                @foreach($recommendations as $book)
                    <article>
                        <div class="mini-cover tone-{{ ($book->id % 5) + 1 }}">
                            {{ strtoupper(substr($book->title,0,1)) }}
                        </div>
                        <div>
                            @php($bookGenres = $book->genres->isNotEmpty() ? $book->genres : collect(preg_split('/\s*,\s*/', $book->genre ?? '', -1, PREG_SPLIT_NO_EMPTY))->map(fn ($name) => (object) ['name' => $name, 'color' => \App\Models\Genre::colorForName($name)]))
                            @if($bookGenres->isNotEmpty())
                                <div class="genre-pills">
                                    @foreach($bookGenres as $genre)
                                        <span class="pill" style="--genre-color:{{ $genre->color ?: \App\Models\Genre::colorForName($genre->name) }}">{{ $genre->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <h3>{{ $book->title }}</h3>
                            <p>{{ $book->author }}</p>
                            <x-owner-count :count="$book->owners_count" />
                            <a href="{{ route('books.show', $book) }}" class="link">View details →</a>
                            <form method="post" action="{{ route('recommendations.add', $book) }}">
                                @csrf
                                <button class="link">+ Add to Want to Read</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</main>

<!-- Enhanced Add Book Modal -->
<dialog id="add-book">
    <div class="modal-head">
        <div>
            <p class="eyebrow">🌱 GROW YOUR SHELF</p>
            <h2>Add a book</h2>
        </div>
        <button data-close-modal aria-label="Close add book dialog">×</button>
    </div>
    <div class="modal-steps">
        <span class="modal-step">1. Start with a title</span>
        <span class="modal-step">2. Pick a shelf</span>
        <span class="modal-step">3. Save it</span>
    </div>
    <p>Start with a title, author, or ISBN. Leaf can suggest details from Google Books and you can fine-tune anything before saving.</p>
    <form method="post" action="{{ route('books.store') }}" id="add-book-form">
        @csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" placeholder="Try a title, author, or ISBN" autocomplete="off" data-title-input>
            <small class="field-help">Tip: start with the title and Leaf will suggest matching details.</small>
            <small class="lookup-status" data-lookup-status></small>
        </label>
        <label class="book-match" data-match-wrap hidden>
            Choose the correct book
            <select data-book-match><option value="">Select a matching edition…</option></select>
        </label>
        <div class="metadata-preview" data-metadata-preview hidden>
            <img data-cover-preview alt="">
            <div>
                <strong data-preview-title></strong>
                <span data-preview-details></span>
            </div>
        </div>
        <div class="two">
            <div>
                <label>
                    Author
                    <input name="author" value="{{ old('author') }}" placeholder="Choose or type an author" autocomplete="off" data-suggestion-input>
                </label>
                <label class="book-match" data-suggestion-wrap="author" hidden>
                    Choose the correct author
                    <select data-suggestion-select="author"><option value="">Select a matching author…</option></select>
                </label>
            </div>
        </div>
        <div class="two">
            <div>
                <label>
                    Genres
                    <input name="genre" value="{{ old('genre') }}" placeholder="e.g., Fiction, Mystery, Science Fiction" autocomplete="off" data-suggestion-input>
                </label>
                <label class="book-match" data-suggestion-wrap="genre" hidden>
                    Choose a matching genre
                    <select data-suggestion-select="genre"><option value="">Select a matching genre…</option></select>
                </label>
            </div>
            <div>
                <label>
                    Publisher
                    <input name="publisher" value="{{ old('publisher') }}" placeholder="Optional" autocomplete="off" data-suggestion-input>
                </label>
                <label class="book-match" data-suggestion-wrap="publisher" hidden>
                    Choose the correct publisher
                    <select data-suggestion-select="publisher"><option value="">Select a matching publisher…</option></select>
                </label>
            </div>
        </div>
        <div>
            <label>
                Published year
                <input type="number" name="published_year" value="{{ old('published_year') }}" placeholder="e.g., 2020" autocomplete="off" data-suggestion-input>
            </label>
            <label class="book-match" data-suggestion-wrap="published_year" hidden>
                Choose the correct publication year
                <select data-suggestion-select="published_year"><option value="">Select a matching year…</option></select>
            </label>
        </div>
        <input type="hidden" name="isbn" value="{{ old('isbn') }}">
        <input type="hidden" name="google_books_id" value="{{ old('google_books_id') }}">
        <input type="hidden" name="cover_url" value="{{ old('cover_url') }}">
        <label>
            Shelf
            <select name="status">
                @foreach(\App\Models\Book::STATUSES as $s => $label)
                    <option value="{{ $s }}" @selected(old('status') === $s)>{{ $label }}</option>
                @endforeach
            </select>
            <small class="field-help">Choose where this book belongs in your personal reading flow.</small>
        </label>
        <button class="primary wide">Add to my library</button>
    </form>
</dialog>

<script>
// Modal functionality
const modal = document.querySelector('#add-book');
const openModal = () => {
    modal.showModal();
    window.setTimeout(() => titleInput?.focus(), 60);
};
// Attach open handler to every control that should open the add-book modal
document.querySelectorAll('[data-open-modal]').forEach(btn => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        openModal();
    });
});
// Close control(s)
document.querySelectorAll('[data-close-modal]').forEach(btn => btn.addEventListener('click', () => modal.close()));
const welcomeTour = document.querySelector('[data-welcome-tour]');
const dismissTourButton = document.querySelector('[data-dismiss-tour]');
const tourDismissed = localStorage.getItem('leaf-welcome-tour-dismissed') === 'true';
if (welcomeTour) {
    if (tourDismissed) {
        welcomeTour.remove();
    } else {
        welcomeTour.classList.add('is-visible');
    }
}
if (welcomeTour && dismissTourButton) {
    dismissTourButton.addEventListener('click', () => {
        welcomeTour.style.opacity = '0.4';
        welcomeTour.style.transition = 'opacity 0.2s ease';
        setTimeout(() => welcomeTour.remove(), 180);
        localStorage.setItem('leaf-welcome-tour-dismissed', 'true');
    });
}
@if($errors->any()) openModal(); @endif

// Add book form with metadata lookup
const addForm = document.querySelector('#add-book-form');
const titleInput = addForm.querySelector('[data-title-input]');
const matchWrap = addForm.querySelector('[data-match-wrap]');
const matchSelect = addForm.querySelector('[data-book-match]');
const lookupStatus = addForm.querySelector('[data-lookup-status]');
const preview = addForm.querySelector('[data-metadata-preview]');
let matches = [];
let lookupTimer;
const suggestionTimers = new WeakMap();

const suggestionConfig = {
    author: {property: 'author', placeholder: 'Select a matching author…'},
    genre: {property: 'genre', placeholder: 'Select a matching genre…'},
    publisher: {property: 'publisher', placeholder: 'Select a matching publisher…'},
    published_year: {property: 'published_year', placeholder: 'Select a matching year…'},
};

async function fetchMetadata(field, value) {
    const params = new URLSearchParams({field, value});
    const response = await fetch(`{{ route('books.metadata') }}?${params}`, {headers:{Accept:'application/json'}});
    const data = await response.json();
    return response.ok ? data.books : [];
}

function fillBook(book) {
    ['title','author','isbn','genre','publisher','published_year','google_books_id','cover_url'].forEach(name => {
        const field = addForm.elements[name];
        if (field && book[name] !== null && book[name] !== undefined) field.value = book[name];
    });
    addForm.querySelectorAll('[data-suggestion-wrap]').forEach(wrap => wrap.hidden = true);
    const cover = preview.querySelector('[data-cover-preview]');
    cover.src = book.cover_url || '';
    cover.hidden = !book.cover_url;
    preview.querySelector('[data-preview-title]').textContent = book.title;
    preview.querySelector('[data-preview-details]').textContent = [book.author,book.published_year,book.publisher].filter(Boolean).join(' · ');
    preview.hidden = false;
    lookupStatus.textContent = '✓ Details filled in. You can edit anything before adding.';
}

titleInput.addEventListener('input', () => {
    clearTimeout(lookupTimer);
    addForm.elements.google_books_id.value = '';
    addForm.elements.isbn.value = '';
    addForm.elements.cover_url.value = '';
    const title = titleInput.value.trim();
    matchWrap.hidden = true;
    preview.hidden = true;
    if (title.length < 2) {
        lookupStatus.textContent = '';
        return;
    }
    lookupStatus.textContent = '🔍 Looking for matching books…';
    lookupTimer = setTimeout(async () => {
        try {
            matches = await fetchMetadata('title', title);
            matchSelect.replaceChildren(new Option(matches.length ? 'Select a matching edition…' : 'No matches found', ''));
            matches.forEach((book,index) => {
                matchSelect.add(new Option([book.title,book.author,book.published_year].filter(Boolean).join(' — '),index));
            });
            matchWrap.hidden = matches.length === 0;
            lookupStatus.textContent = matches.length ? `✓ ${matches.length} possible matches found.` : 'No match found. You can enter the details manually.';
        } catch {
            matches = [];
            lookupStatus.textContent = '⚠ Could not fetch details. You can still enter them manually.';
        }
    }, 450);
});

matchSelect.addEventListener('change', () => {
    if (matchSelect.value !== '') fillBook(matches[Number(matchSelect.value)]);
});

addForm.querySelectorAll('[data-suggestion-input]').forEach(input => {
    input.addEventListener('input', () => {
        clearTimeout(suggestionTimers.get(input));
        const value = input.value.trim();
        const config = suggestionConfig[input.name];
        const wrap = addForm.querySelector(`[data-suggestion-wrap="${input.name}"]`);
        const select = addForm.querySelector(`[data-suggestion-select="${input.name}"]`);
        wrap.hidden = true;
        if (value.length < 2) {
            select.replaceChildren(new Option(config.placeholder, ''));
            return;
        }

        suggestionTimers.set(input, setTimeout(async () => {
            try {
                const books = await fetchMetadata(input.name, value);
                if (input.value.trim() !== value) return;
                const suggestions = new Set();
                books.forEach(book => {
                    const values = input.name === 'genre' && Array.isArray(book.genres)
                        ? book.genres
                        : [book[config.property]];
                    values.forEach(suggestion => {
                        if (suggestion !== null && suggestion !== undefined && String(suggestion).trim()) {
                            suggestions.add(String(suggestion).trim());
                        }
                    });
                });
                select.replaceChildren(new Option(config.placeholder, ''));
                Array.from(suggestions).forEach(value => select.add(new Option(value, value)));
                wrap.hidden = suggestions.size === 0;
            } catch {
                select.replaceChildren(new Option(config.placeholder, ''));
                wrap.hidden = true;
            }
        }, 450));
    });
});

addForm.querySelectorAll('[data-suggestion-select]').forEach(select => {
    select.addEventListener('change', () => {
        if (!select.value) return;
        addForm.elements[select.dataset.suggestionSelect].value = select.value;
        select.closest('[data-suggestion-wrap]').hidden = true;
    });
});

// Grid / Shelf view toggle
const collectionGrid = document.querySelector('[data-collection-grid]');
const viewButtons = document.querySelectorAll('[data-view-btn]');
const setCollectionView = (view) => {
    viewButtons.forEach((button) => {
        const selected = button.dataset.viewBtn === view;
        button.classList.toggle('active', selected);
        button.setAttribute('aria-pressed', String(selected));
    });
    collectionGrid.classList.toggle('shelf-view', view === 'shelf');
};
setCollectionView(localStorage.getItem('collection-view') === 'shelf' ? 'shelf' : 'grid');
viewButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
        localStorage.setItem('collection-view', btn.dataset.viewBtn);
        setCollectionView(btn.dataset.viewBtn);
    });
});

// Surprise me feature
const surpriseBtn = document.querySelector('[data-surprise-me]');
const wishlistBooks = @json($wishlistBooks);
const revealSurprise = (pick) => {
    const card = document.querySelector(`#book-${pick.id}`);
    if (!card) {
        window.location.href = `{{ route('library.index') }}?surprise=${pick.id}#book-${pick.id}`;
        return;
    }
    card.classList.remove('surprise-pick');
    void card.offsetWidth;
    card.classList.add('surprise-pick');
    card.scrollIntoView({behavior: 'smooth', block: 'center', inline: 'center'});
    setTimeout(() => { window.location.href = pick.url; }, 1500);
};
if (surpriseBtn) {
    surpriseBtn.addEventListener('click', () => {
        if (wishlistBooks.length === 0) {
            surpriseBtn.textContent = '🎲 Nothing on your want-to-read list yet';
            setTimeout(() => surpriseBtn.textContent = '🎲 Surprise me', 2200);
            return;
        }
        surpriseBtn.disabled = true;
        revealSurprise(wishlistBooks[Math.floor(Math.random() * wishlistBooks.length)]);
    });
}
const requestedSurprise = Number(new URLSearchParams(window.location.search).get('surprise'));
if (requestedSurprise) {
    const pick = wishlistBooks.find((book) => book.id === requestedSurprise);
    if (pick) setTimeout(() => revealSurprise(pick), 250);
}

// Close modal on backdrop click
modal.addEventListener('click', (e) => {
    if (e.target === modal) modal.close();
});

// Keyboard navigation for modal
modal.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') modal.close();
});

// Prevent accidental double saves while a request is in progress.
document.querySelectorAll('form[method="post"]').forEach(form => {
    form.addEventListener('submit', event => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        if (!form.checkValidity()) return;
        form.dataset.submitting = 'true';
        form.querySelectorAll('button[type="submit"], button:not([type])').forEach(button => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
    });
});
</script>

</body>
</html>
