
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password | Restonest</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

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

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--restonest-bg);
            color: var(--restonest-ink);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .login-page {
            min-height: 100vh;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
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

        /* RIGHT RESET PASSWORD PANEL */

        .login-form-panel {
            padding: 55px 65px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-heading {
            margin-bottom: 30px;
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
            margin: 5px 0 9px;
        }

        .login-heading p {
            color: var(--restonest-muted);
            font-size: 14px;
            line-height: 1.6;
            margin: 0;
        }

        .login-form .form-label {
            font-size: 15px;
            font-weight: 600;
            color: #354235;
            margin-bottom: 9px;
            display: block;
        }

        .login-input-wrap {
            position: relative;
        }

        .login-input-wrap .input-icon {
            position: absolute;
            left: 16px;
            top: 50%;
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
            width: 100%;
            min-height: 54px;
            border: 1px solid var(--restonest-line);
            border-radius: 10px;
            background: #fbfcfa;
            padding: 12px 45px;
            font-size: 14px;
            color: var(--restonest-ink);
            transition: all .25s ease;
            outline: none;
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

        .password-hint {
            margin: 8px 0 0;
            color: var(--restonest-muted);
            font-size: 12px;
        }

        .btn-restonest {
            margin-top: 10px;
            width: 100%;
            min-height: 54px;
            border: 0;
            border-radius: 10px;
            background: var(--restonest-green);
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            transition: all .25s ease;
            box-shadow: 0 7px 16px rgb(35 138 22 / 17%);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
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

        .btn-restonest:disabled {
            opacity: .75;
            cursor: not-allowed;
            transform: none;
        }

        .reset-feedback {
            padding: 13px 15px;
            margin-bottom: 22px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.6;
        }

        .reset-feedback.error {
            background: #fff0f0;
            color: #b42318;
            border: 1px solid #f5d2d0;
        }

        .reset-feedback.success {
            background: #eff9ec;
            color: #176d13;
            border: 1px solid #d6ebce;
        }

        .reset-feedback.loading {
            background: #f2f7ef;
            color: #536b4e;
            border: 1px solid #e2ebdd;
        }

        .reset-loader {
            width: 17px;
            height: 17px;
            border: 2px solid rgb(255 255 255 / 40%);
            border-top-color: #fff;
            border-radius: 50%;
            animation: reset-spin .7s linear infinite;
            display: none;
        }

        .reset-loader.show {
            display: inline-block;
        }

        @keyframes reset-spin {
            to {
                transform: rotate(360deg);
            }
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

            .brand-features {
                display: none;
            }

            .login-form-panel {
                padding: 35px 28px;
            }

            .login-heading {
                margin-bottom: 27px;
            }

            .login-heading .welcome-text {
                font-size: 26px;
            }

            .login-heading h1 {
                font-size: 25px;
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
</head>

<body>

<main class="login-page">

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
                <span class="welcome-text">Secure your account</span>
                <p>Enter and confirm your new password to regain access to your account.</p>
            </div>

            <div id="reset-feedback" class="reset-feedback" role="status" aria-live="polite" hidden></div>

            <form id="reset-password-form"
                  action="{{ url('/api/reset-password') }}"
                  method="POST"
                  class="login-form">

                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="token" value="{{ $token }}">

                <div style="margin-bottom:22px;">
                    <label for="password" class="form-label">New password</label>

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
                            minlength="12"
                            required
                            autocomplete="new-password"
                            placeholder="Enter your new password"
                            class="form-control">

                        <button type="button"
                                class="password-toggle"
                                data-password-toggle="password"
                                aria-label="Show password"
                                aria-pressed="false">

                            <svg viewBox="0 0 24 24">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>

                        </button>
                    </div>

                    <p class="password-hint">Use at least 12 characters.</p>
                </div>

                <div style="margin-bottom:25px;">
                    <label for="password_confirmation" class="form-label">Confirm new password</label>

                    <div class="login-input-wrap">
                        <span class="input-icon">
                            <svg viewBox="0 0 24 24">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>

                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            minlength="12"
                            required
                            autocomplete="new-password"
                            placeholder="Confirm your new password"
                            class="form-control">

                        <button type="button"
                                class="password-toggle"
                                data-password-toggle="password_confirmation"
                                aria-label="Show password"
                                aria-pressed="false">

                            <svg viewBox="0 0 24 24">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>

                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-restonest">
                    <span>Reset password</span>

                    <svg style="width:17px;height:17px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                        <path d="m12 5 7 7-7 7"></path>
                    </svg>

                    <span id="reset-password-loader" class="reset-loader" aria-hidden="true"></span>
                </button>

            </form>

        </section>

    </div>

</main>

<script>
    const form = document.getElementById('reset-password-form');
    const feedback = document.getElementById('reset-feedback');
    const submitButton = form.querySelector('button[type="submit"]');
    const loader = document.getElementById('reset-password-loader');

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', function () {
            const passwordInput = document.getElementById(this.dataset.passwordToggle);
            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
            this.setAttribute('aria-pressed', String(isPassword));

            this.innerHTML = isPassword
                ? '<svg viewBox="0 0 24 24"><path d="M3 3l18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-3 3.8"></path><path d="M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"></path></svg>'
                : '<svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
        });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');

        loader.classList.add('show');

        feedback.hidden = false;
        feedback.className = 'reset-feedback loading';
        feedback.textContent = 'Updating your password...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });

            const result = await response.json();

            if (!response.ok) {
                feedback.className = 'reset-feedback error';
                feedback.textContent = Object.values(result.errors || {}).flat()[0]
                    || result.message
                    || 'Unable to reset your password.';

                submitButton.disabled = false;
                return;
            }

            feedback.className = 'reset-feedback success';
            feedback.textContent = result.message;

            form.querySelectorAll('input[type="password"]').forEach((input) => {
                input.value = '';
            });

        } catch {
            feedback.className = 'reset-feedback error';
            feedback.textContent = 'Unable to reach the server. Please try again.';

            submitButton.disabled = false;
        } finally {
            submitButton.removeAttribute('aria-busy');
            loader.classList.remove('show');
        }
    });
</script>

</body>
</html>
