@extends('layouts.admin')

@section('title', 'Master admin sign in')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<style>
    :root {
        --restonest-green: #238a16;
        --restonest-green-dark: #176d13;
        --restonest-lime: #e8f443;
        --restonest-ink: #1d2b1d;
        --restonest-muted: #5f6b5f;
        --restonest-line: #dfe5d8;
        --restonest-bg: #f6f7f3;
    }

    body {
        background: var(--restonest-bg);
        color: var(--restonest-ink);
    }

    .login-panel {
        background: #fff;
        border: 1px solid var(--restonest-line);
        border-radius: 0.5rem;
    }

    .login-mark {
        color: var(--restonest-green);
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        text-decoration: none;
    }

    .login-mark img {
        display: block;
        height: 3rem;
        width: auto;
    }

    .login-mark:focus-visible {
        outline: 2px solid var(--restonest-green);
        outline-offset: 3px;
    }

    .login-muted {
        color: var(--restonest-muted);
    }

    .login-form .form-control {
        border-color: #cfd8c7;
        min-height: 3rem;
    }

    .login-form .form-control:focus {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 0.2rem rgb(35 138 22 / 16%);
    }

    .form-check-input:checked {
        background-color: var(--restonest-green);
        border-color: var(--restonest-green);
    }

    .form-check-input:focus {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 0.2rem rgb(35 138 22 / 16%);
    }

    .btn-restonest {
        background: var(--restonest-green);
        border-color: var(--restonest-green);
        color: #fff;
        min-height: 3rem;
    }

    .btn-restonest:hover,
    .btn-restonest:focus-visible {
        background: var(--restonest-green-dark);
        border-color: var(--restonest-green-dark);
        color: #fff;
    }

    .btn-restonest:focus-visible {
        box-shadow: 0 0 0 0.2rem rgb(35 138 22 / 30%);
    }
</style>
@endsection

@section('body')
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="w-100" style="max-width: 26rem">
        <div class="text-center mb-4">
            <a href="{{ url('/') }}" class="login-mark"><img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest"></a>
        </div>

        <div class="login-panel p-4 p-sm-5">
            <h1 class="h4 fw-bold mb-1">Master admin sign in</h1>
            <p class="login-muted mb-4">Sign in to manage restaurants.</p>

            @if ($errors->any())
                <div role="alert" class="alert alert-danger" aria-live="polite">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="form-control">
                </div>
                <div class="form-check mb-4">
                    <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
                    <label for="remember" class="form-check-label">Remember me</label>
                </div>
                <button type="submit" class="btn btn-restonest w-100 fw-semibold">Sign in</button>
            </form>
        </div>

        <p class="login-muted small text-center mt-3 mb-0">Authorized access only.</p>
    </div>
</main>
@endsection