<header class="site-bar">
    <div class="container">
        <nav class="navbar" aria-label="Điều hướng chính">
            <a href="{{ url('/') }}" class="brand">
                <span class="brand-mark" aria-hidden="true">L</span>
                <span class="brand-name">
                    Lamplight
                    <span class="brand-sub">Hệ thống quản lý thư viện</span>
                </span>
            </a>

            <div class="nav-collapse" id="mainNav">
                <ul class="site-nav">
                    <li>
                        <a class="nav-link {{ request()->is('books*') ? 'active' : '' }}" href="{{ url('/books') }}">Sách</a>
                    </li>
                    <li>
                        <a class="nav-link {{ request()->is('categories*') ? 'active' : '' }}" href="{{ url('/categories') }}">Thể loại</a>
                    </li>

                    @auth
                        {{-- Menu dành riêng cho Độc giả --}}
                        @if(auth()->user()->hasPermission('self_loans.view'))
                            <li>
                                <a class="nav-link {{ request()->is('bookshelves*') ? 'active' : '' }}" href="{{ url('/bookshelves') }}">Kệ sách</a>
                            </li>
                            <li>
                                <a class="nav-link {{ request()->is('borrows/my-loans*') ? 'active' : '' }}" href="{{ url('/borrows/my-loans') }}">Lịch sử mượn</a>
                            </li>
                        @endif

                        {{-- Menu dành riêng cho Thủ thư & Admin --}}
                        @if(auth()->user()->hasPermission('loans.view'))
                            <li>
                                <a class="nav-link {{ request()->is('borrows*') && !request()->is('borrows/my-loans*') ? 'active' : '' }}" href="{{ url('/borrows') }}">Mượn trả</a>
                            </li>
                            <li>
                                <a class="nav-link {{ request()->is('users*') ? 'active' : '' }}" href="{{ url('/users') }}">Độc giả</a>
                            </li>
                        @endif

                        {{-- Menu dành riêng cho Admin --}}
                        @if(auth()->user()->hasPermission('dashboard.view'))
                            <li>
                                <a class="nav-link {{ request()->is('dashboard*') ? 'active' : '' }}" href="{{ url('/dashboard/stats') }}">Thống kê</a>
                            </li>
                        @endif

                        <li>
                            <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-editorial-outline" style="padding: 0.25rem 0.6rem; font-size: 0.8rem; margin-left: 0.5rem;">
                                    Đăng xuất ({{ auth()->user()->full_name }})
                                </button>
                            </form>
                        </li>
                    @else
                        <li>
                            <a class="btn btn-editorial" style="margin-left: 0.5rem;" href="{{ route('login') }}">Đăng nhập</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </nav>
    </div>
</header>