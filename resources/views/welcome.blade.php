<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#238a16">
    <title>Restonest | Restaurant operations, in rhythm</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-restonest-cream font-sans text-restonest-ink antialiased">
    <header class="bg-white">
        <nav aria-label="Main navigation" class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-5 sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-2xl font-black tracking-tight text-restonest-green">
                <img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest" class="h-10 w-auto">
            </a>
            <div class="hidden items-center gap-8 text-sm font-semibold text-restonest-muted md:flex">
                <a href="#features" class="transition hover:text-restonest-green">Features</a>
                <a href="#workflow" class="transition hover:text-restonest-green">How it works</a>
            </div>
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center rounded-full bg-restonest-green px-5 text-sm font-bold text-white transition hover:bg-restonest-green-dark">
                Admin sign in
            </a>
        </nav>
    </header>

    <main>
        <section class="relative isolate overflow-hidden bg-restonest-green text-white">
            <div aria-hidden="true" class="absolute -left-44 -top-56 size-[34rem] rounded-full border border-white/10"></div>
            <div aria-hidden="true" class="absolute -left-20 -top-32 size-96 rounded-full border border-white/10"></div>
            <div aria-hidden="true" class="absolute -bottom-48 right-0 size-[32rem] rounded-full bg-restonest-green-dark/40 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-[0.95fr_1.05fr] lg:gap-16 lg:py-24">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-[0.18em] text-white/90">
                        <span class="size-2 rounded-full bg-restonest-lime"></span>
                        Made for hospitality
                    </span>
                    <h1 class="mt-7 text-5xl font-black leading-[1.04] tracking-tight sm:text-6xl lg:text-7xl">
                        Bring your restaurant's day into
                        <span class="text-restonest-lime">good rhythm.</span>
                    </h1>
                    <p class="mt-6 max-w-xl text-base leading-7 text-white/80 sm:text-lg">
                        Keep menus, tables and service details organized with a restaurant workspace designed around the way your team works.
                    </p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-restonest-lime px-6 font-bold text-restonest-green-dark shadow-lg shadow-black/10 transition hover:brightness-95">
                            Open admin workspace
                            <span aria-hidden="true" class="ml-2 text-lg">→</span>
                        </a>
                        <a href="#features" class="inline-flex min-h-12 items-center justify-center rounded-full border border-white/30 px-6 font-bold text-white transition hover:bg-white/10">
                            Explore the system
                        </a>
                    </div>
                    <p class="mt-7 text-sm text-white/70">A central view for your team, with each restaurant's data kept separate.</p>
                </div>

                <div class="relative mx-auto w-full max-w-2xl">
                    <div aria-hidden="true" class="absolute -right-7 -top-7 size-24 rounded-full bg-restonest-lime sm:size-32"></div>
                    <div aria-hidden="true" class="absolute -bottom-8 -left-8 size-28 rounded-full border-[18px] border-white/15"></div>
                    <div class="relative rounded-[1.75rem] border border-white/40 bg-white p-3 shadow-[0_35px_80px_-28px_rgba(0,0,0,0.5)] sm:p-5">
                        <div class="flex items-center justify-between gap-4 border-b border-restonest-line px-2 pb-4">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 place-items-center rounded-xl bg-restonest-lime text-lg text-restonest-green">✦</span>
                                <div>
                                    <p class="text-sm font-extrabold text-restonest-ink">Service overview</p>
                                    <p class="text-xs text-restonest-muted">Sample restaurant workspace</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-restonest-cream px-3 py-1.5 text-xs font-bold text-restonest-green">Today</span>
                        </div>

                        <div class="grid gap-3 p-2 pt-4 sm:grid-cols-3">
                            <div class="rounded-2xl bg-restonest-cream p-4">
                                <p class="text-xs font-semibold text-restonest-muted">Open tables</p>
                                <p class="mt-2 text-2xl font-black text-restonest-ink">08</p>
                                <div class="mt-3 h-1.5 rounded-full bg-restonest-line"><div class="h-1.5 w-2/3 rounded-full bg-restonest-green"></div></div>
                            </div>
                            <div class="rounded-2xl bg-restonest-cream p-4">
                                <p class="text-xs font-semibold text-restonest-muted">Menu items</p>
                                <p class="mt-2 text-2xl font-black text-restonest-ink">24</p>
                                <div class="mt-3 h-1.5 rounded-full bg-restonest-line"><div class="h-1.5 w-4/5 rounded-full bg-restonest-green"></div></div>
                            </div>
                            <div class="rounded-2xl bg-restonest-lime/50 p-4">
                                <p class="text-xs font-semibold text-restonest-green-dark">Service status</p>
                                <p class="mt-2 inline-flex items-center gap-2 text-sm font-black text-restonest-green-dark"><span class="size-2 rounded-full bg-restonest-green"></span>Ready</p>
                                <div class="mt-3 h-1.5 rounded-full bg-restonest-green/15"><div class="h-1.5 w-full rounded-full bg-restonest-green"></div></div>
                            </div>
                        </div>

                        <div class="mt-1 rounded-2xl border border-restonest-line p-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-sm font-extrabold text-restonest-ink">Popular menu</p>
                                <span class="text-xs font-semibold text-restonest-muted">Sample items</span>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div class="flex items-center gap-3 rounded-xl bg-restonest-cream/70 p-3">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white text-xl">🍲</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-restonest-ink">House special</p>
                                        <p class="mt-1 text-xs text-restonest-muted">Main course</p>
                                    </div>
                                    <span class="ml-auto text-sm font-extrabold text-restonest-green">₹</span>
                                </div>
                                <div class="flex items-center gap-3 rounded-xl bg-restonest-cream/70 p-3">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white text-xl">🥗</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-restonest-ink">Garden bowl</p>
                                        <p class="mt-1 text-xs text-restonest-muted">Fresh picks</p>
                                    </div>
                                    <span class="ml-auto text-sm font-extrabold text-restonest-green">₹</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="features" class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-restonest-green">A better service flow</p>
                <h2 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">The essentials, working together</h2>
                <p class="mt-4 text-base leading-7 text-restonest-muted">A calmer way to keep the everyday details of restaurant service in view.</p>
            </div>

            <div class="mt-10 grid gap-4 md:grid-cols-3">
                <article class="rounded-3xl border border-restonest-line bg-white p-7 shadow-sm">
                    <span class="grid size-12 place-items-center rounded-2xl bg-restonest-lime text-xl text-restonest-green">✦</span>
                    <h3 class="mt-6 text-lg font-extrabold">Menu, made manageable</h3>
                    <p class="mt-2 text-sm leading-6 text-restonest-muted">Keep categories, dishes and options organized so updates are easy to find.</p>
                </article>
                <article class="rounded-3xl border border-restonest-line bg-white p-7 shadow-sm">
                    <span class="grid size-12 place-items-center rounded-2xl bg-restonest-cream text-xl text-restonest-green">⌂</span>
                    <h3 class="mt-6 text-lg font-extrabold">A clear view of the floor</h3>
                    <p class="mt-2 text-sm leading-6 text-restonest-muted">Keep dining tables, floors and service details in a shared restaurant workspace.</p>
                </article>
                <article class="rounded-3xl border border-restonest-line bg-white p-7 shadow-sm">
                    <span class="grid size-12 place-items-center rounded-2xl bg-restonest-cream text-xl text-restonest-green">↗</span>
                    <h3 class="mt-6 text-lg font-extrabold">Separate by restaurant</h3>
                    <p class="mt-2 text-sm leading-6 text-restonest-muted">Central access stays simple while each restaurant keeps its own data space.</p>
                </article>
            </div>
        </section>

        <section id="workflow" class="bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                <div class="grid gap-10 lg:grid-cols-[0.75fr_1.25fr] lg:items-end">
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-restonest-green">Getting started</p>
                        <h2 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">A few steps to a more organized shift</h2>
                    </div>
                    <p class="max-w-2xl text-base leading-7 text-restonest-muted">Start with the restaurant basics, then build out the workspace around your team's needs.</p>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-3">
                    <article class="rounded-3xl bg-restonest-cream p-6">
                        <span class="text-sm font-black text-restonest-green">01 / SET UP</span>
                        <h3 class="mt-5 text-lg font-extrabold">Create a workspace</h3>
                        <p class="mt-2 text-sm leading-6 text-restonest-muted">Add a restaurant and its first owner account.</p>
                    </article>
                    <article class="rounded-3xl bg-restonest-cream p-6">
                        <span class="text-sm font-black text-restonest-green">02 / ORGANIZE</span>
                        <h3 class="mt-5 text-lg font-extrabold">Bring in the details</h3>
                        <p class="mt-2 text-sm leading-6 text-restonest-muted">Shape the workspace around your menu and dining floor.</p>
                    </article>
                    <article class="rounded-3xl bg-restonest-cream p-6">
                        <span class="text-sm font-black text-restonest-green">03 / GET GOING</span>
                        <h3 class="mt-5 text-lg font-extrabold">Keep service in rhythm</h3>
                        <p class="mt-2 text-sm leading-6 text-restonest-muted">Give your team one clear place for day-to-day operations.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="px-5 py-14 sm:px-8 sm:py-20">
            <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-7 rounded-[2rem] bg-restonest-lime px-7 py-9 sm:px-12 sm:py-12 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-restonest-green-dark">Your restaurant, in rhythm</p>
                    <h2 class="mt-3 text-3xl font-black tracking-tight text-restonest-ink sm:text-4xl">Make room for a smoother service.</h2>
                </div>
                <a href="{{ route('login') }}" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-full bg-restonest-green px-6 font-bold text-white transition hover:bg-restonest-green-dark">
                    Go to admin
                    <span aria-hidden="true" class="ml-2 text-lg">→</span>
                </a>
            </div>
        </section>
    </main>

    <footer class="bg-restonest-green text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-7 text-sm sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-lg font-black tracking-tight">
                <img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest" class="h-9 w-auto">
            </a>
            <p class="text-white/70">Restaurant workspaces, thoughtfully organized.</p>
            <a href="{{ route('login') }}" class="font-semibold text-restonest-lime hover:underline">Admin sign in</a>
        </div>
    </footer>
</body>
</html>
