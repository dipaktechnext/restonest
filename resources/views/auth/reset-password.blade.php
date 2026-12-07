<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset password | Restonest</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-restonest-cream text-restonest-ink">
    <main class="mx-auto flex min-h-screen max-w-lg items-center justify-center px-5 py-12">
        <section class="w-full rounded-3xl border border-restonest-line bg-white p-7 shadow-sm sm:p-10">
            <a href="{{ url('/') }}" class="inline-block"><img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest" class="h-10 w-auto"></a>
            <h1 class="mt-8 text-3xl font-black tracking-tight">Choose a new password</h1>
            <p class="mt-3 text-sm leading-6 text-restonest-muted">Enter and confirm your new password to regain access to your account.</p>

            <div id="reset-feedback" class="mt-6 hidden rounded-xl bg-restonest-cream p-4 text-sm" role="status" aria-live="polite"></div>

            <form id="reset-password-form" action="{{ url('/api/reset-password') }}" method="POST" class="mt-7 grid gap-5">
                <input type="hidden" name="email" value="{{ $email }}">
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="grid gap-2">
                    <label for="password" class="text-sm font-semibold">New password</label>
                    <input id="password" name="password" type="password" minlength="12" required autocomplete="new-password" class="min-h-12 rounded-xl border border-restonest-line px-4 outline-none focus:border-restonest-green focus:ring-2 focus:ring-restonest-green/20">
                    <p class="text-xs text-restonest-muted">Use at least 12 characters.</p>
                </div>

                <div class="grid gap-2">
                    <label for="password_confirmation" class="text-sm font-semibold">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password" class="min-h-12 rounded-xl border border-restonest-line px-4 outline-none focus:border-restonest-green focus:ring-2 focus:ring-restonest-green/20">
                </div>

                <button type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-restonest-green px-5 font-bold text-white transition hover:bg-restonest-green-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-restonest-green">
                    <span>Reset password</span>
                    <span id="reset-password-loader" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                </button>
            </form>
        </section>
    </main>

    <script>
        const form = document.getElementById('reset-password-form');
        const feedback = document.getElementById('reset-feedback');
        const submitButton = form.querySelector('button[type="submit"]');
        const loader = document.getElementById('reset-password-loader');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            loader.classList.remove('hidden');
            feedback.classList.remove('hidden', 'text-red-700', 'text-restonest-green-dark');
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
                    feedback.classList.add('text-red-700');
                    feedback.textContent = Object.values(result.errors || {}).flat()[0]
                        || result.message
                        || 'Unable to reset your password.';

                    submitButton.disabled = false;
                    return;
                }

                feedback.classList.add('text-restonest-green-dark');
                feedback.textContent = result.message;
                form.querySelectorAll('input[type="password"]').forEach((input) => {
                    input.value = '';
                });
            } catch {
                feedback.classList.add('text-red-700');
                feedback.textContent = 'Unable to reach the server. Please try again.';
                submitButton.disabled = false;
            } finally {
                submitButton.removeAttribute('aria-busy');
                loader.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
