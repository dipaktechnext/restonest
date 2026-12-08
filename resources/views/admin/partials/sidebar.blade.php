<aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
    <a href="{{ route('admin.dashboard') }}" data-ajax-page class="admin-sidebar-brand" aria-label="Restonest admin dashboard">
        <img src="{{ url('/public/images/restonest-logo.png') }}" alt="Restonest">
    </a>

    <div class="admin-sidebar-label">Workspace</div>
    <nav class="admin-sidebar-nav">
        <a href="{{ route('admin.dashboard') }}" data-ajax-page
            @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.dashboard')])>
            <span class="admin-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="1"></rect><rect x="13.5" y="3.5" width="7" height="7" rx="1"></rect><rect x="3.5" y="13.5" width="7" height="7" rx="1"></rect><rect x="13.5" y="13.5" width="7" height="7" rx="1"></rect></svg>
            </span>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('admin.restaurants.index') }}" data-ajax-page
            @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.restaurants.*') && ! request()->routeIs('admin.restaurants.create')])>
            <span class="admin-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M4 20.5V9.5l8-5 8 5v11"></path><path d="M8 20.5v-6h8v6M3 20.5h18M8 9h.01M12 9h.01M16 9h.01"></path></svg>
            </span>
            <span>Restaurants</span>
        </a>
        <a href="{{ route('admin.restaurants.create') }}" data-ajax-page
            @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.restaurants.create') || request()->routeIs('admin.restaurants.verify*')])>
            <span class="admin-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
            </span>
            <span>Create restaurant</span>
        </a>
    </nav>

    <div class="admin-sidebar-label">Subscriptions</div>
    <nav class="admin-sidebar-nav" aria-label="Subscription management">
        <a href="{{ route('admin.subscriptions.index') }}" data-ajax-page
            @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.subscriptions.*')])>
            <span class="admin-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg>
            </span>
            <span>Subscriptions</span>
        </a>
        <a href="{{ route('admin.plans.index') }}" data-ajax-page
            @class(['admin-nav-link', 'is-active' => request()->routeIs('admin.plans.*')])>
            <span class="admin-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"></path></svg>
            </span>
            <span>Plans &amp; features</span>
        </a>
    </nav>

    <div class="admin-sidebar-account">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="admin-sidebar-logout">
                Sign out
                <span class="admin-nav-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
    </svg>
</span>
            </button>
        </form>
    </div>
</aside>
