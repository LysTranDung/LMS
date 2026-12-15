<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Thư viện')  | Thư viện Lamplight</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📖</text></svg>">

    <!-- Fraunces (tiêu đề) + Be Vietnam Pro (nội dung, thiết kế riêng cho tiếng Việt) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --paper: #f4f6f3;
            --surface: #ffffff;
            --ink: #14231b;
            --ink-soft: #4d5d54;
            --forest: #1f4d3a;
            --forest-dark: #153828;
            --brass: #b8862b;
            --brass-soft: #f5ead2;
            --line: #d8dfd9;
            --danger: #a4332b;
            --radius: 10px;
            --radius-sm: 7px;
            --shadow: 0 1px 2px rgba(20, 35, 27, .06), 0 8px 24px -12px rgba(20, 35, 27, .18);

            /* Ghi đè biến của Bootstrap để toàn bộ component ăn theo theme */
            --bs-body-bg: var(--paper);
            --bs-body-color: var(--ink);
            --bs-body-font-family: 'Be Vietnam Pro', system-ui, sans-serif;
            --bs-border-color: var(--line);
            --bs-link-color: var(--forest);
            --bs-link-hover-color: var(--forest-dark);
            --bs-primary: var(--forest);
            --bs-primary-rgb: 31, 77, 58;
        }

        html, body { height: 100%; }
        body {
            display: flex;
            flex-direction: column;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        main { flex: 1 0 auto; }

        h1, h2, h3, h4, .brand-name {
            font-family: 'Fraunces', Georgia, serif;
            font-weight: 600;
            letter-spacing: -0.01em;
            color: var(--ink);
        }

        :focus-visible {
            outline: 2px solid var(--brass);
            outline-offset: 2px;
        }

        .skip-link {
            position: absolute;
            left: 1rem;
            top: -4rem;
            background: var(--forest);
            color: #fff;
            padding: .5rem 1rem;
            border-radius: var(--radius-sm);
            z-index: 2000;
        }
        .skip-link:focus { top: 1rem; color: #fff; }

        /* ===== Thanh điều hướng ===== */
        .site-bar {
            background: var(--forest);
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        .site-bar .navbar { padding: .75rem 0; }

        .brand {
            display: flex;
            align-items: center;
            gap: .7rem;
            text-decoration: none;
            color: #fff;
        }
        .brand:hover { color: #fff; }
        .brand-mark {
            width: 38px; height: 38px;
            display: grid; place-items: center;
            background: var(--brass);
            color: var(--forest-dark);
            border-radius: 9px;
            flex-shrink: 0;
        }
        .brand-name {
            color: #fff;
            font-size: 1.35rem;
            line-height: 1;
        }
        .brand-sub {
            display: block;
            font-family: 'Be Vietnam Pro', sans-serif;
            font-size: .72rem;
            font-weight: 400;
            color: rgba(255, 255, 255, .65);
            margin-top: .25rem;
        }

        .site-nav .nav-link {
            color: rgba(255, 255, 255, .78);
            font-weight: 500;
            font-size: .95rem;
            padding: .5rem .9rem;
            border-radius: var(--radius-sm);
            transition: background-color .15s, color .15s;
        }
        .site-nav .nav-link:hover { color: #fff; background: rgba(255, 255, 255, .09); }
        .site-nav .nav-link.active {
            color: #fff;
            background: rgba(255, 255, 255, .14);
            box-shadow: inset 0 -2px 0 var(--brass);
        }

        .navbar-toggler {
            border-color: rgba(255, 255, 255, .35);
            color: #fff;
        }
        .navbar-toggler:focus { box-shadow: 0 0 0 2px var(--brass); }
        .navbar-toggler-icon { filter: invert(1); }

        /* ===== Đầu trang nội dung ===== */
        .page-head {
            padding: 2.25rem 0 1.5rem;
            border-bottom: 1px solid var(--line);
            margin-bottom: 2rem;
        }
        .page-head h1 {
            font-size: clamp(1.75rem, 3.5vw, 2.5rem);
            margin: 0;
        }
        .page-head .lead-text {
            color: var(--ink-soft);
            margin: .4rem 0 0;
            max-width: 60ch;
        }

        /* ===== Nút ===== */
        .btn {
            border-radius: var(--radius-sm);
            font-weight: 500;
            padding: .55rem 1.1rem;
        }
        .btn-primary, .btn-editorial {
            --bs-btn-bg: var(--forest);
            --bs-btn-border-color: var(--forest);
            --bs-btn-hover-bg: var(--forest-dark);
            --bs-btn-hover-border-color: var(--forest-dark);
            --bs-btn-active-bg: var(--forest-dark);
            --bs-btn-active-border-color: var(--forest-dark);
            --bs-btn-color: #fff;
            --bs-btn-hover-color: #fff;
            --bs-btn-active-color: #fff;
            --bs-btn-focus-shadow-rgb: 184, 134, 43;
            background: var(--forest);
            border: 1px solid var(--forest);
            color: #fff;
        }
        .btn-editorial:hover { background: var(--forest-dark); color: #fff; }
        .btn-outline-primary, .btn-editorial-outline {
            --bs-btn-color: var(--forest);
            --bs-btn-border-color: var(--forest);
            --bs-btn-hover-bg: var(--forest);
            --bs-btn-hover-border-color: var(--forest);
            --bs-btn-hover-color: #fff;
            --bs-btn-active-bg: var(--forest-dark);
            --bs-btn-active-border-color: var(--forest-dark);
            --bs-btn-focus-shadow-rgb: 184, 134, 43;
            background: transparent;
            color: var(--forest);
            border: 1px solid var(--forest);
        }
        .btn-editorial-outline:hover { background: var(--forest); color: #fff; }
        .btn:focus-visible { box-shadow: 0 0 0 3px rgba(184, 134, 43, .45); outline: none; }

        /* ===== Card, bảng, form ===== */
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid var(--line);
            font-family: 'Fraunces', serif;
            font-weight: 600;
        }

        .table {
            --bs-table-bg: var(--surface);
            --bs-table-hover-bg: #eef3ef;
            --bs-table-border-color: var(--line);
            margin-bottom: 0;
        }
        .table thead th {
            font-size: .82rem;
            font-weight: 600;
            color: var(--ink-soft);
            background: #eaf0ec;
            border-bottom: 1px solid var(--line);
            padding: .8rem 1rem;
            white-space: nowrap;
        }
        .table td { padding: .85rem 1rem; vertical-align: middle; }
        .table-wrap {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            overflow-x: auto;
            box-shadow: var(--shadow);
        }

        .form-label { font-weight: 500; font-size: .9rem; margin-bottom: .35rem; }
        .form-control, .form-select {
            border: 1px solid #b9c5bc;
            border-radius: var(--radius-sm);
            padding: .6rem .85rem;
            background-color: var(--surface);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--forest);
            box-shadow: 0 0 0 3px rgba(31, 77, 58, .18);
        }
        .form-text { color: var(--ink-soft); }
        .invalid-feedback { color: var(--danger); }

        .badge {
            font-weight: 500;
            border-radius: 999px;
            padding: .4em .8em;
        }
        .badge.text-bg-primary { background: var(--forest) !important; }
        .badge.text-bg-warning { background: var(--brass-soft) !important; color: #6d4d0d !important; }

        .pagination {
            --bs-pagination-color: var(--forest);
            --bs-pagination-hover-color: var(--forest-dark);
            --bs-pagination-hover-bg: #eaf0ec;
            --bs-pagination-active-bg: var(--forest);
            --bs-pagination-active-border-color: var(--forest);
            --bs-pagination-focus-box-shadow: 0 0 0 3px rgba(184, 134, 43, .4);
            --bs-pagination-border-color: var(--line);
            --bs-pagination-border-radius: var(--radius-sm);
        }

        /* ===== Thông báo ===== */
        .flash {
            border-radius: var(--radius);
            border: 1px solid var(--line);
            border-left-width: 4px;
            background: var(--surface);
            box-shadow: var(--shadow);
            padding: .9rem 1.1rem;
        }
        .flash-success { border-left-color: var(--forest); }
        .flash-error   { border-left-color: var(--danger); }
        .flash ul { margin: .4rem 0 0; padding-left: 1.1rem; }

        /* ===== Chân trang ===== */
        .site-footer {
            flex-shrink: 0;
            margin-top: 4rem;
            background: var(--surface);
            border-top: 1px solid var(--line);
            padding: 1.75rem 0;
            color: var(--ink-soft);
            font-size: .88rem;
        }
        .site-footer a { color: var(--ink-soft); }

        @media (max-width: 991.98px) {
            .site-nav { padding: .75rem 0 .25rem; }
            .site-nav .nav-link.active { box-shadow: inset 3px 0 0 var(--brass); }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; scroll-behavior: auto !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <a href="#noi-dung" class="skip-link">Bỏ qua điều hướng</a>

    <header class="site-bar">
        <div class="container">
            <nav class="navbar navbar-expand-lg p-0" aria-label="Điều hướng chính">
                <a href="{{ url('/') }}" class="brand">
                    <span class="brand-mark" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16z"/>
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        </svg>
                    </span>
                    <span class="brand-name">
                        Lamplight
                        <span class="brand-sub">Hệ thống quản lý thư viện</span>
                    </span>
                </a>

                <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse"
                        data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse justify-content-end" id="mainNav">
                    <ul class="navbar-nav site-nav gap-lg-1 align-items-lg-center">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('books.index', 'books.show') ? 'active' : '' }}" href="{{ url('/books') }}"
                               @if(request()->routeIs('books.index', 'books.show')) aria-current="page" @endif>Sách</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('categories*') || request()->is('genres*') ? 'active' : '' }}" href="{{ route('categories.index') }}"
                               @if(request()->is('categories*') || request()->is('genres*')) aria-current="page" @endif>Thể loại</a>
                        </li>
                        @auth
                            @if(auth()->user()->hasPermission('loans.view'))
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('borrows.index', 'borrows.checkout', 'borrows.checkin', 'borrows.show') || request()->is('loans*') ? 'active' : '' }}" href="{{ route('borrows.index') }}"
                                       @if(request()->routeIs('borrows.index', 'borrows.checkout', 'borrows.checkin', 'borrows.show') || request()->is('loans*')) aria-current="page" @endif>Mượn trả</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('borrows.returns') ? 'active' : '' }}" href="{{ route('borrows.returns') }}"
                                       @if(request()->routeIs('borrows.returns')) aria-current="page" @endif>Lịch sử trả</a>
                                </li>
                                @if(auth()->user()->hasPermission('users.view'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ request()->routeIs('users.index', 'users.show', 'users.fine_payments.show') ? 'active' : '' }}" href="{{ route('users.index') }}"
                                           @if(request()->routeIs('users.index', 'users.show', 'users.fine_payments.show')) aria-current="page" @endif>Độc giả</a>
                                    </li>
                                @endif
                                @if(auth()->user()->hasPermission('books.create'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ request()->routeIs('books.create', 'books.edit') ? 'active' : '' }}" href="{{ route('books.create') }}"
                                           @if(request()->routeIs('books.create', 'books.edit')) aria-current="page" @endif>Thêm sách</a>
                                    </li>
                                @endif
                                @if(auth()->user()->hasPermission('users.create'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ request()->routeIs('users.create') ? 'active' : '' }}" href="{{ route('users.create') }}"
                                           @if(request()->routeIs('users.create')) aria-current="page" @endif>Tạo độc giả</a>
                                    </li>
                                @endif
                                @if(auth()->user()->hasPermission('dashboard.view'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ request()->is('dashboard*') ? 'active' : '' }}" href="{{ route('dashboard.index') }}"
                                           @if(request()->is('dashboard*')) aria-current="page" @endif>Dashboard</a>
                                    </li>
                                @endif
                            @elseif(auth()->user()->hasPermission('self_loans.view'))
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->is('bookshelves*') ? 'active' : '' }}" href="{{ route('bookshelves.index') }}"
                                           @if(request()->is('bookshelves*')) aria-current="page" @endif>Kệ sách</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->is('borrows/my-loans*') ? 'active' : '' }}" href="{{ route('borrows.my_loans') }}"
                                           @if(request()->is('borrows/my-loans*')) aria-current="page" @endif>Lịch sử mượn</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item">
                                <a class="nav-link {{ request()->is('login') ? 'active' : '' }}" href="{{ route('login') }}"
                                   @if(request()->is('login')) aria-current="page" @endif>Đăng nhập</a>
                            </li>
                        @endauth
                    </ul>
                    @auth
                        <form action="{{ route('logout') }}" method="POST" class="ms-lg-3">
                            @csrf
                            <button type="submit" class="nav-link border-0 bg-transparent text-white">Đăng xuất</button>
                        </form>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main id="noi-dung" class="container">
        {{-- Tiêu đề trang: mỗi view con khai báo @section('page-title') --}}
        @hasSection('page-title')
            <div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div>
                    <h1>@yield('page-title')</h1>
                    @hasSection('page-subtitle')
                        <p class="lead-text">@yield('page-subtitle')</p>
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @yield('header-actions')
                </div>
            </div>
        @else
            <div class="pt-4"></div>
            @hasSection('header-actions')
                <div class="d-flex justify-content-end gap-2 mb-3">@yield('header-actions')</div>
            @endif
        @endif

        {{-- Thông báo --}}
        @if(session('success'))
            <div class="flash flash-success mb-4" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="flash flash-error mb-4" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="flash flash-error mb-4" role="alert">
                <strong>Chưa lưu được. Hãy kiểm tra lại:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
            <span>© {{ now()->year }} Lamplight, hệ thống quản lý thư viện</span>
            <span>Hôm nay: {{ now()->format('d/m/Y') }}</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>