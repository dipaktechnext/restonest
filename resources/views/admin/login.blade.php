
@extends('layouts.admin')

@section('title', 'Master admin sign in')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">

<style>
    :root {
        --restonest-green: #238a16;
        --restonest-green-dark: #176d13;
        --restonest-lime: #77fd65;
        --restonest-ink: #1d2b1d;
        --restonest-muted: #778176;
        --restonest-line: #e6ebe2;
        --restonest-bg: #f4f7f1;
    }

    body {
        background: var(--restonest-bg);
        color: var(--restonest-ink);
        font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    .login-page {
        min-height: 100vh;
        padding: 24px;
    }

    .login-wrapper {
        width: 100%;
        max-width: 1100px;
        min-height: 570px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: #fff;
        border-radius: 22px;
        overflow: hidden;
        box-shadow: 0 25px 80px rgb(25 55 20 / 9%);
        border: 1px solid #e8ede5;
    }

    /* LEFT BRAND PANEL */

    .login-brand-panel {
        position: relative;
        overflow: hidden;
        background: linear-gradient(145deg, #176d13 0%, #238a16 55%, #3b9e2b 100%);
        padding: 55px 48px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        color: #fff;
    }

    .brand-decoration {
       position: absolute;
       border: 1px solid #ffffff05;
       background: #ffffff12;
       border-radius: 50%;
       pointer-events: none;
    }

    .brand-decoration.one {
        width: 430px;
        height: 430px;
        right: -210px;
        top: -160px;
    }

    .brand-decoration.two {
        width: 340px;
        height: 340px;
        right: -140px;
        top: -110px;
    }

    .brand-decoration.three {
        width: 300px;
        height: 300px;
        left: -170px;
        bottom: -130px;
    }

    .brand-logo {
        position: relative;
        z-index: 2;
    }

    .brand-logo img {
        width: auto;
        max-width: 190px;
        max-height: 55px;
        object-fit: contain;
        filter: brightness(0) invert(1);
    }

    .brand-content {
        position: relative;
        z-index: 2;
        max-width: 390px;
        margin: 0;
    }

    .brand-content h2 {
        font-size: clamp(32px, 4vw, 42px);
        line-height: 1.15;
        font-weight: 800;
        letter-spacing: -1.5px;
        margin-bottom: 20px;
    }

    .brand-content h2 span {
        color: var(--restonest-lime);
    }

    .brand-content p {
        font-size: 15px;
        line-height: 1.8;
        color: rgb(255 255 255 / 78%);
        margin: 0;
    }

    .brand-features {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .brand-feature {
        display: flex;
        align-items: center;
        gap: 12px;
        color: rgb(255 255 255 / 90%);
        font-size: 13px;
        font-weight: 500;
    }

    .brand-feature-icon {
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: rgb(255 255 255 / 14%);
        color: var(--restonest-lime);
        flex-shrink: 0;
    }

    .brand-feature-icon svg {
        width: 16px;
        height: 16px;
        fill: none;
        stroke: currentColor;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

  

    /* RIGHT LOGIN PANEL */

    .login-form-panel {
        padding: 55px 65px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .login-heading {
        margin-bottom: 35px;
    }

    .login-heading .welcome-text {
            display: block;
    color: var(--restonest-green);
    font-size: 30px;
    font-weight: 700;
    }

    .login-heading h1 {
        font-size: 30px;
        font-weight: 800;
        letter-spacing: -1px;
        color: var(--restonest-ink);
        margin-bottom: 9px;
    }

    .login-heading p {
        color: var(--restonest-muted);
        font-size: 14px;
        margin: 0;
    }

    .login-form .form-label {
            font-size: 15px;
    font-weight: 600;
    color: #354235;
    margin-bottom: 9px;
    }

    .login-input-wrap {
        position: relative;
    }

    .login-input-wrap .input-icon {
        position: absolute;
        left: 16px;
        top: 44%;
        transform: translateY(-50%);
        width: 19px;
        height: 19px;
        color: #8c9a87;
        pointer-events: none;
    }

    .login-input-wrap .input-icon svg {
        width: 100%;
        height: 100%;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.7;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .login-form .form-control {
        min-height: 54px;
        border: 1px solid var(--restonest-line);
        border-radius: 10px;
        background: #fbfcfa;
        padding: 12px 45px;
        font-size: 14px;
        color: var(--restonest-ink);
        transition: all .25s ease;
    }

    .login-form .form-control::placeholder {
        color: #a6afa2;
    }

    .login-form .form-control:focus {
        border-color: var(--restonest-green);
        background: #fff;
        box-shadow: 0 0 0 4px rgb(35 138 22 / 9%);
    }

    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        border: 0;
        background: transparent;
        color: #8c9a87;
        padding: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
    }

    .password-toggle svg {
        width: 19px;
        height: 19px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .password-toggle:hover {
        color: var(--restonest-green);
    }

    .form-check {
        display: flex;
        align-items: center;
        gap: 9px;
    }

    .form-check-input {
        width: 17px;
        height: 17px;
        margin: 0;
        border-color: #cbd5c6;
        cursor: pointer;
    }

    .form-check-input:checked {
        background-color: var(--restonest-green);
        border-color: var(--restonest-green);
    }

    .form-check-input:focus {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 3px rgb(35 138 22 / 12%);
    }

    .form-check-label {
        font-size: 13px;
        color: var(--restonest-muted);
        cursor: pointer;
    }

    .btn-restonest {
    margin-top: 35px;
    min-height: 54px;
    border: 0;
    border-radius: 10px;
    background: var(--restonest-green);
    color: #fff;
    font-size: 16px;
    font-weight: 500;
    transition: all .25s ease;
    box-shadow: 0 7px 16px rgb(35 138 22 / 17%);
    }

    .btn-restonest:hover,
    .btn-restonest:focus-visible {
        background: var(--restonest-green-dark);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgb(35 138 22 / 25%);
    }

    .btn-restonest:focus-visible {
        outline: 3px solid rgb(35 138 22 / 25%);
        outline-offset: 3px;
    }

    .login-error {
        border-radius: 9px;
        font-size: 13px;
    }

    @media (max-width: 767px) {
        .login-page {
            padding: 15px;
        }

        .login-wrapper {
            max-width: 470px;
            min-height: auto;
            grid-template-columns: 1fr;
            border-radius: 16px;
        }

        .login-brand-panel {
            padding: 28px 30px;
            min-height: 225px;
        }

        .brand-logo img {
            max-height: 42px;
        }

        .brand-content {
            margin: 35px 0 0;
        }

        .brand-content h2 {
            font-size: 29px;
            margin-bottom: 10px;
        }

        .brand-content p {
            font-size: 13px;
        }

        .brand-tag {
            margin-bottom: 15px;
        }

        .brand-features,
        .brand-footer {
            display: none;
        }

        .login-form-panel {
            padding: 35px 28px;
        }

        .login-heading {
            margin-bottom: 27px;
        }

        .login-heading h1 {
            font-size: 26px;
        }
    }

    @media (min-width: 768px) and (max-width: 991px) {
        .login-form-panel {
            padding: 45px 35px;
        }

        .login-brand-panel {
            padding: 45px 32px;
        }
    }
</style>
@endsection

@section('body')
<main class="login-page d-flex align-items-center justify-content-center">

    <div class="login-wrapper">

        <section class="login-brand-panel">

            <div class="brand-decoration one"></div>
            <div class="brand-decoration two"></div>
            <div class="brand-decoration three"></div>

            <div class="brand-logo">
                <a href="{{ url('/') }}">
                    <img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest">
                </a>
            </div>

            <div class="brand-content">

                <h2>Manage smarter.<br><span>Grow faster.</span></h2>

                <p>
                    Everything you need to manage restaurants,
                    streamline operations and deliver exceptional
                    customer experiences, all in one place.
                </p>
            </div>

            <div class="brand-features">

                <div class="brand-feature">
                    <span class="brand-feature-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M3 3v18h18"></path>
                            <path d="m19 9-5 5-4-4-4 4"></path>
                        </svg>
                    </span>
                    Real-time business insights
                </div>

                <div class="brand-feature">
                    <span class="brand-feature-icon">
                        <svg viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                            <path d="M8 2v4M16 2v4M3 10h18"></path>
                        </svg>
                    </span>
                    Simplified restaurant operations
                </div>

                <div class="brand-feature">
                    <span class="brand-feature-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                    </span>
                    Secure and reliable management
                </div>

            </div>

        </section>

        <section class="login-form-panel">

            <div class="login-heading">
                <span class="welcome-text">Welcome back</span>
                <p>Enter your credentials to access your dashboard.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="alert alert-danger login-error" aria-live="polite">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf

                <div class="mb-4">
                    <label for="email" class="form-label">Email address</label>

                    <div class="login-input-wrap">
                        <span class="input-icon">
                            <svg viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                <path d="m3 7 9 6 9-6"></path>
                            </svg>
                        </span>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            placeholder="Enter your email address"
                            required
                            autofocus
                            autocomplete="username"
                            class="form-control">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>

                    <div class="login-input-wrap">
                        <span class="input-icon">
                            <svg viewBox="0 0 24 24">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                            class="form-control">

                        <button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" id="passwordIcon">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input
                        id="remember"
                        name="remember"
                        type="checkbox"
                        value="1"
                        class="form-check-input">

                    <label for="remember" class="form-check-label">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="btn btn-restonest w-100">
                    Sign in to dashboard
                    <svg style="width:17px;height:17px;margin-left:8px;vertical-align:middle;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                        <path d="m12 5 7 7-7 7"></path>
                    </svg>
                </button>

            </form>


        </section>

    </div>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('passwordToggle');

        if (passwordInput && passwordToggle) {
            passwordToggle.addEventListener('click', function () {
                const isPassword = passwordInput.type === 'password';

                passwordInput.type = isPassword ? 'text' : 'password';

                passwordToggle.setAttribute(
                    'aria-label',
                    isPassword ? 'Hide password' : 'Show password'
                );

                passwordToggle.setAttribute('aria-pressed', String(isPassword));

                passwordToggle.innerHTML = isPassword
                    ? '<svg viewBox="0 0 24 24"><path d="M3 3l18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-3 3.8"></path><path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"></path></svg>'
                    : '<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
            });
        }
    });
</script>
@endsection
