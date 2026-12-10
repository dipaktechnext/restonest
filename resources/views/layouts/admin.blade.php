<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Restonest Admin')</title>
    {{-- @vite(['resources/css/app.css', 'resources/js/app.js']) --}}
    @yield('styles')
    @if (request()->routeIs('admin.*'))
        <style>
            .admin-workspace {
                --admin-sidebar-width: 13.5rem;
                min-height: 100vh;
                background: #f5f6f4;
            }

            .btn-success {
                font-size: 15px;
                font-weight: 500;
                display: flex;
                align-items: center;
                gap: 5px;
                border-radius: 8px;
            }

            .admin-sidebar {
                position: fixed;
                z-index: 1045;
                inset: 0 auto 0 0;
                display: flex;
                width: var(--admin-sidebar-width);
                flex-direction: column;
                padding: 1.25rem 0.85rem 0.9rem;
                border-right: 1px solid #e3e7e1;
                background: #fff;
                color: #263126;
            }

            .admin-sidebar-brand {
                display: inline-flex;
                width: fit-content;
                align-items: center;
                justify-content: center;
                padding: 0.2rem 0.45rem;
            }

            .admin-sidebar-brand img {
                display: block;
                width: auto;
                max-width: 10rem;
                height: auto;
            }

            .admin-sidebar-label {
                margin: 1.55rem 0 0.45rem;
                padding: 0 0.7rem;
                color: #737d73;
                font-size: 0.74rem;
                font-weight: 700;
            }

            .admin-sidebar-nav {
                display: grid;
                gap: 0.15rem;
            }

            .admin-nav-link {
                display: flex;
                min-height: 2.65rem;
                align-items: center;
                gap: 0.65rem;
                padding: 0.55rem 0.7rem;
                border-left: 2px solid transparent;
                border-radius: 0.3rem;
                color: #4a574a;
                font-size: 0.86rem;
                font-weight: 500;
                text-decoration: none;
                transition: background-color 120ms ease, color 120ms ease;
            }

            .admin-nav-link:hover,
            .admin-nav-link:focus-visible,
            .admin-nav-link.is-active {
                border-left-color: #27841d;
                background: #f0f6ee;
                color: #1d6418;
            }

            .admin-nav-icon {
                display: inline-flex;
                width: 1.25rem;
                height: 1.25rem;
                flex: 0 0 auto;
                align-items: center;
                justify-content: center;
            }

            .admin-nav-icon svg {
                width: 1.15rem;
                height: 1.15rem;
                fill: none;
                stroke: currentColor;
                stroke-linecap: round;
                stroke-linejoin: round;
                stroke-width: 1.7;
            }

            .admin-sidebar-account {
                margin-top: auto;
                padding: 0.9rem 0.3rem 0;
                border-top: 1px solid #e8ebe7;
            }

            .admin-sidebar-user {
                overflow: hidden;
                color: #263126;
                font-size: 0.84rem;
                font-weight: 600;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .admin-sidebar-email {
                overflow: hidden;
                margin-top: 0.15rem;
                color: #778177;
                font-size: 0.74rem;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .admin-sidebar-logout {
                width: 100%;
                margin-top: 0.85rem;
                padding: 0.58rem 0.75rem;
                border: none;
                border-radius: 0.35rem;
                background: #d61f1f;
                color: #ffffff;
                font-size: 0.82rem;
                font-weight: 700;
                display: flex;
                align-items: center;
                gap: 0.65rem;
                text-decoration: none;
                transition: background-color 120ms ease, color 120ms ease;
                justify-content: center;
            }

            .admin-sidebar-logout:hover,
            .admin-sidebar-logout:focus-visible {
                border-color: #c9d8c5;
                background: #f4f8f2;
                color: #1d6418;
            }

            .admin-main {
                min-width: 0;
                min-height: 100vh;
                margin-left: var(--admin-sidebar-width);
            }

            .admin-topbar {
                position: sticky;
                z-index: 1030;
                top: 0;
                display: flex;
                min-height: 3.7rem;
                align-items: center;
                justify-content: flex-end;
                padding: 0.55rem 1.5rem;
                border-bottom: 1px solid #e3e7e1;
                background: #fff;
            }

            .admin-profile {
                display: flex;
                min-width: 0;
                align-items: center;
                gap: 0.65rem;
            }

            .admin-profile-mark {
                display: inline-flex;
                width: 2.15rem;
                height: 2.15rem;
                flex: 0 0 auto;
                align-items: center;
                justify-content: center;
                border: 1px solid #dfe7dc;
                border-radius: 50%;
                background: #f4f7f2;
                color: #42633d;
            }

            .admin-profile-mark svg {
                width: 1.1rem;
                height: 1.1rem;
                fill: none;
                stroke: currentColor;
                stroke-linecap: round;
                stroke-linejoin: round;
                stroke-width: 1.6;
            }

            .admin-profile-details {
                min-width: 0;
                text-align: right;
            }

            .admin-profile-name,
            .admin-profile-email {
                overflow: hidden;
                max-width: 15rem;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .admin-profile-name {
                color: #263126;
                font-size: 0.82rem;
                font-weight: 600;
            }

            .admin-profile-email {
                color: #778177;
                font-size: 0.72rem;
            }

            .admin-mobile-nav-toggle,
            .admin-sidebar-backdrop {
                display: none;
            }

            .admin-mobile-nav-toggle svg {
                width: 1.1rem;
                height: 1.1rem;
                fill: none;
                stroke: currentColor;
                stroke-linecap: round;
                stroke-width: 1.8;
            }

            @media (max-width: 991.98px) {
                .admin-sidebar {
                    transform: translateX(-100%);
                    transition: transform 180ms ease;
                }

                .admin-workspace.is-sidebar-open .admin-sidebar {
                    transform: translateX(0);
                    padding-top: 4rem;
                }

                .admin-workspace.is-sidebar-open .admin-sidebar-backdrop {
                    position: fixed;
                    z-index: 1040;
                    inset: 0;
                    display: block;
                    background: rgb(22 33 23 / 32%);
                }

                .admin-main {
                    margin-left: 0;
                }

                .admin-topbar {
                    justify-content: space-between;
                    min-height: 3.7rem;
                    padding-right: 1rem;
                    padding-left: 1rem;
                }

                .admin-mobile-nav-toggle {
                    position: static;
                    display: inline-flex;
                    width: 2.5rem;
                    height: 2.5rem;
                    align-items: center;
                    justify-content: center;
                    padding: 0.4rem;
                    border: 0;
                    border-radius: 0;
                    background: transparent;
                    color: #285d23;
                }
            }

            @media (max-width: 575.98px) {
                .admin-profile-email {
                    display: none;
                }

                .admin-profile-name {
                    max-width: 11rem;
                }
            }

            @media (prefers-reduced-motion: reduce) {

                .admin-nav-link,
                .admin-sidebar {
                    transition: none;
                }
            }
        </style>
    @endif
</head>

<body class="min-vh-100">
    @if (request()->routeIs('admin.*'))
        <div class="admin-workspace" data-admin-workspace>
            <div class="admin-sidebar-backdrop" data-admin-sidebar-backdrop></div>
            @include('admin.partials.sidebar')
            <div class="admin-main">
                <header class="admin-topbar">
                    <button type="button" class="admin-mobile-nav-toggle" data-admin-sidebar-toggle
                        aria-label="Toggle navigation" aria-controls="admin-sidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <div class="admin-profile" role="group" aria-label="Signed-in user profile">
                        <div class="admin-profile-details">
                            <div class="admin-profile-name">{{ auth()->user()->name }}</div>
                            <div class="admin-profile-email">{{ auth()->user()->email }}</div>
                        </div>
                        <span class="admin-profile-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="3.2"></circle>
                                <path d="M5.5 20a6.5 6.5 0 0 1 13 0"></path>
                            </svg>
                        </span>
                    </div>
                </header>
                @yield('body')
            </div>
        </div>
    @else
        @yield('body')
    @endif
    <script>
        const renderAdminPage = async (response, updateHistory = true) => {
            if (!response.ok) {
                throw new Error(`Request failed with status ${response.status}.`);
            }

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('text/html')) {
                throw new Error('The server returned an unexpected response.');
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const pageUrl = new URL(response.url, window.location.href);
            if (pageUrl.origin !== window.location.origin) {
                throw new Error('The server returned an unexpected page.');
            }

            if (updateHistory && pageUrl.href !== window.location.href) {
                window.history.pushState({}, '', pageUrl.href);
            } else if (!updateHistory && pageUrl.href !== window.location.href) {
                window.history.replaceState({}, '', pageUrl.href);
            }

            document.documentElement.innerHTML = page.documentElement.innerHTML;

            const pageScript = document.querySelector('script[data-admin-page-script]');
            if (pageScript) {
                const executableScript = document.createElement('script');
                Array.from(pageScript.attributes).forEach((attribute) => {
                    executableScript.setAttribute(attribute.name, attribute.value);
                });
                executableScript.textContent = pageScript.textContent;
                pageScript.replaceWith(executableScript);
            }
        };

        const showAdminFormError = (form) => {
            let alert = form.parentElement.querySelector('[data-ajax-error]');
            if (!alert) {
                alert = document.createElement('div');
                alert.className = 'alert alert-danger';
                alert.setAttribute('data-ajax-error', '');
                alert.setAttribute('role', 'alert');
                form.parentElement.insertBefore(alert, form);
            }

            alert.textContent = 'The request could not be completed. Please try again.';
        };

        document.addEventListener('submit', async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.method.toUpperCase() !== 'POST') {
                return;
            }

            event.preventDefault();
            if (form.dataset.ajaxSubmitting === 'true') {
                return;
            }

            form.dataset.ajaxSubmitting = 'true';
            form.setAttribute('aria-busy', 'true');
            const submitButton = form.querySelector('button[type="submit"], input[type="submit"]');
            let loadingSpinner = null;
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');

                if (submitButton instanceof HTMLButtonElement) {
                    loadingSpinner = document.createElement('span');
                    loadingSpinner.className = 'spinner-border spinner-border-sm me-2';
                    loadingSpinner.setAttribute('aria-hidden', 'true');
                    submitButton.prepend(loadingSpinner);
                }
            }

            try {
                const response = await fetch(form.action, {
                    method: form.method.toUpperCase(),
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                await renderAdminPage(response);
            } catch (error) {
                console.error(error);
                form.dataset.ajaxSubmitting = 'false';
                form.removeAttribute('aria-busy');
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.removeAttribute('aria-busy');
                }
                if (loadingSpinner) {
                    loadingSpinner.remove();
                }
                showAdminFormError(form);
            }
        });

        document.addEventListener('click', async (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const link = event.target.closest('a[data-ajax-page]');
            if (!(link instanceof HTMLAnchorElement) ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey ||
                (link.target && link.target !== '_self')) {
                return;
            }

            const pageUrl = new URL(link.href, window.location.href);
            if (pageUrl.origin !== window.location.origin) {
                return;
            }

            event.preventDefault();
            document.querySelector('[data-admin-workspace]')?.classList.remove('is-sidebar-open');
            document.querySelector('[data-admin-sidebar-toggle]')?.setAttribute('aria-expanded', 'false');

            try {
                const response = await fetch(pageUrl.href, {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                await renderAdminPage(response);
            } catch (error) {
                console.error(error);
                const alert = document.createElement('div');
                alert.className = 'alert alert-danger';
                alert.setAttribute('role', 'alert');
                alert.textContent = 'The page could not be loaded. Please try again.';
                document.querySelector('main')?.prepend(alert);
            }
        });

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const toggle = event.target.closest('[data-admin-sidebar-toggle]');
            const workspace = document.querySelector('[data-admin-workspace]');

            if (toggle && workspace) {
                const isOpen = workspace.classList.toggle('is-sidebar-open');
                toggle.setAttribute('aria-expanded', String(isOpen));

                return;
            }

            if (
                event.target.closest('[data-admin-sidebar-backdrop]') ||
                event.target.closest('#admin-sidebar a')
            ) {
                workspace?.classList.remove('is-sidebar-open');
                document.querySelector('[data-admin-sidebar-toggle]')?.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelector('[data-admin-workspace]')?.classList.remove('is-sidebar-open');
                document.querySelector('[data-admin-sidebar-toggle]')?.setAttribute('aria-expanded', 'false');
            }
        });

        window.addEventListener('popstate', async () => {
            try {
                const response = await fetch(window.location.href, {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                await renderAdminPage(response, false);
            } catch (error) {
                console.error(error);
            }
        });
    </script>
</body>

</html>
