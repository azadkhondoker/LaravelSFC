<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Member Portal') - Member Management</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style>
        body { background: #f5f7fb; color: #233044; }
        .portal-nav { background: #172b4d; }
        .portal-nav .navbar-brand, .portal-nav .nav-link { color: #fff; }
        .portal-nav .nav-link.active { color: #9ec5fe; font-weight: 700; }
        .portal-main { max-width: 1180px; }
        .portal-card { border: 0; box-shadow: 0 3px 16px rgba(20, 40, 70, .07); }
        .portal-stat { min-height: 120px; }
        .portal-stat strong { display: block; font-size: 1.5rem; }
        .notice-content { white-space: pre-wrap; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg portal-nav">
        <div class="container portal-main">
            <a class="navbar-brand fw-bold" href="{{ route('member.dashboard') }}">Member Portal</a>
            <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#memberNav" aria-controls="memberNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="memberNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}" href="{{ route('member.dashboard') }}">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('member.notices') ? 'active' : '' }}" href="{{ route('member.notices') }}">Notices</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('member.members') ? 'active' : '' }}" href="{{ route('member.members') }}">Members</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('member.withdrawals*') ? 'active' : '' }}" href="{{ route('member.withdrawals') }}">Withdrawal requests</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('member.loan-applications*') ? 'active' : '' }}" href="{{ route('member.loan-applications') }}">Loan applications</a></li>
                </ul>
                <div class="d-flex align-items-center gap-3 text-white">
                    <span>{{ request()->attributes->get('member')?->name }}</span>
                    <form method="POST" action="{{ route('member.logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-light" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
    <main class="container portal-main py-4">
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
