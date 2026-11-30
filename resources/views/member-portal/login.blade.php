<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Member login - Member Management</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
</head>
<body class="bg-light">
    <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="card shadow-sm border-0 w-100" style="max-width: 460px">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-2">Member login</h1>
                <p class="text-muted mb-4">Use the member ID and Gmail address saved when your membership was created.</p>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('member.login.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="member_code" class="form-label">Member ID</label>
                        <input id="member_code" name="member_code" value="{{ old('member_code') }}" class="form-control" autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="email" class="form-label">Gmail address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control" autocomplete="email" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Open member dashboard</button>
                </form>
                <div class="text-center mt-3"><a href="{{ route('login') }}">Admin login</a></div>
            </div>
        </div>
    </main>
</body>
</html>
