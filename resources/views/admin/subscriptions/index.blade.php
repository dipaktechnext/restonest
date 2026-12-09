@extends('layouts.admin')

@section('title', 'Subscriptions')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<style>
    .admin-data-page {
        --admin-ink: #243024;
        --admin-muted: #717a71;
        --admin-border: #e1e8df;
        --admin-green: #26751d;
        --admin-green-soft: #edf7eb;
        --admin-surface: #fff;
        --admin-background: #f7f9f6;
        --admin-blue: #315f96;
        --admin-blue-soft: #f0f6ff;
        --admin-amber: #8a641c;
        --admin-amber-soft: #fff6e8;
        --admin-red: #a33b35;
        --admin-red-soft: #fff2f1;
        --admin-shadow: 0 0.25rem 1rem rgb(28 54 28 / 4%);
        color: var(--admin-ink);
    }

    .admin-data-muted { color: var(--admin-muted); }

    .admin-data-page :focus-visible {
        outline: 3px solid rgb(38 117 29 / 25%);
        outline-offset: 2px;
    }

    /* ---------- Heading ---------- */
    .admin-page-heading {
        padding: 1.35rem 1.5rem;
        border: 1px solid var(--admin-border);
        border-radius: 1rem;
        background: linear-gradient(120deg, #fff 30%, #f0f7ee);
    }

    .admin-page-heading h1 { letter-spacing: -0.03em; font-size: 22px; }
    .admin-page-heading .btn { border-radius: 0.65rem; font-weight: 600; }

    .admin-attention-link {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        margin-top: 0.6rem;
        padding: 0.25rem 0.65rem;
        border-radius: 999px;
        background: var(--admin-amber-soft);
        color: var(--admin-amber);
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
    }

    .admin-attention-link:hover { text-decoration: underline; color: var(--admin-amber); }

    /* ---------- Shared bits ---------- */
    .admin-data-panel,
    .admin-subscription-stat {
        border: 1px solid var(--admin-border);
        border-radius: 0.8rem;
        background: var(--admin-surface);
        box-shadow: var(--admin-shadow);
    }

    .admin-count-chip,
    .admin-status-badge,
    .admin-account-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.62rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 650;
        line-height: 1.2;
        white-space: nowrap;
    }

    .admin-count-chip {
        border-color: var(--admin-border);
        background: #fff;
        color: #526052;
    }

    .admin-status-badge::before {
        width: 0.45rem;
        height: 0.45rem;
        border-radius: 50%;
        background: currentColor;
        content: "";
    }

    .admin-status-active { border-color: #cde8c8; background: #edf8eb; color: #216a19; }
    .admin-status-scheduled { border-color: #d3e2f5; background: var(--admin-blue-soft); color: var(--admin-blue); }
    .admin-status-expired { border-color: #f1d4d2; background: var(--admin-red-soft); color: var(--admin-red); }
    .admin-status-neutral { border-color: #e3e7e1; background: #f6f7f5; color: #596259; }

    .admin-account-badge { padding: 0.15rem 0.5rem; background: #f0f3ef; color: #596259; font-size: 0.7rem; }
    .admin-account-badge-verified { background: #edf8eb; color: #216a19; }
    .admin-account-badge-unverified { background: var(--admin-amber-soft); color: var(--admin-amber); }

    /* ---------- Stats ---------- */
    .admin-subscription-stat {
        height: 100%;
        padding: 1rem 1.1rem;
    }

    .admin-subscription-stat-label { color: var(--admin-muted); font-size: 0.82rem; font-weight: 600; }

    .admin-subscription-stat-value {
        margin-top: 0.3rem;
        font-size: 1.85rem;
        font-weight: 700;
        letter-spacing: -0.04em;
        line-height: 1.1;
    }

    .admin-subscription-stat-note { margin-top: 0.4rem; color: var(--admin-muted); font-size: 0.78rem; }

    .admin-meter {
        height: 0.35rem;
        margin-top: 0.6rem;
        overflow: hidden;
        border-radius: 999px;
        background: #e6ede3;
    }

    .admin-meter > span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: var(--admin-green);
    }

    .admin-subscription-stat-warn { border-color: #f0dfbd; background: #fffcf5; }
    .admin-subscription-stat-warn .admin-subscription-stat-value { color: var(--admin-amber); }

    /* ---------- Toolbar ---------- */
    .admin-section-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .admin-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.9rem;
    }

    .admin-search { position: relative; flex: 1 1 16rem; max-width: 24rem; }

    .admin-search svg {
        position: absolute;
        top: 50%;
        left: 0.75rem;
        transform: translateY(-50%);
        color: var(--admin-muted);
        pointer-events: none;
    }

    .admin-search .form-control {
        padding-left: 2.2rem;
        border-color: var(--admin-border);
        border-radius: 0.65rem;
    }

    .admin-search .form-control:focus {
        border-color: var(--admin-green);
        box-shadow: 0 0 0 0.2rem rgb(38 117 29 / 15%);
    }

    .admin-chip-group { display: flex; flex-wrap: wrap; gap: 0.4rem; }

    .admin-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.35rem 0.75rem;
        border: 1px solid var(--admin-border);
        border-radius: 999px;
        background: #fff;
        color: var(--admin-ink);
        font-size: 0.82rem;
        cursor: pointer;
        transition: background-color 140ms ease, border-color 140ms ease;
    }

    .admin-chip:hover { background: #f8fbf7; }

    .admin-chip[aria-pressed="true"] {
        border-color: var(--admin-green);
        background: var(--admin-green-soft);
        color: var(--admin-green);
        font-weight: 650;
    }

    .admin-chip-count { color: var(--admin-muted); font-size: 0.75rem; font-variant-numeric: tabular-nums; }
    .admin-chip[aria-pressed="true"] .admin-chip-count { color: var(--admin-green); }

    .admin-toolbar-actions { margin-left: auto; display: flex; gap: 1rem; }

    .admin-link-button {
       background: #eaf7e6;
    color: #278a0e;
    padding: 5px 12px;
    border-radius: 25px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: all .2s ease;
    border: 1px solid #45af2b;
    }

    .admin-link-button:hover { text-decoration: underline; }

    /* ---------- List ---------- */
    .admin-subscription-list {
        overflow: hidden;
        border: 1px solid var(--admin-border);
        border-radius: 0.9rem;
        background: var(--admin-surface);
        box-shadow: var(--admin-shadow);
    }

    .admin-subscription-grid {
        display: grid;
        grid-template-columns: minmax(13rem, 1.35fr) repeat(3, minmax(7.5rem, 0.8fr)) minmax(8.5rem, 0.8fr) 2rem;
        align-items: center;
        gap: 1.1rem;
    }

    .admin-subscription-head {
        display: none;
        padding: 0.65rem 1.15rem 0.65rem calc(1.15rem + 3px);
        border-bottom: 1px solid #e8eee6;
        background: var(--admin-background);
        color: var(--admin-muted);
        font-size: 0.78rem;
        font-weight: 650;
    }

    .admin-subscription-entry { border-left: 3px solid transparent; }
    .admin-subscription-entry + .admin-subscription-entry { border-top: 1px solid #e8eee6; }
    .admin-subscription-entry[hidden] { display: none; }
    .admin-subscription-entry[data-status="active"] { border-left-color: #5aa94e; }
    .admin-subscription-entry[data-status="scheduled"] { border-left-color: #6f9bd1; }
    .admin-subscription-entry[data-status="expired"] { border-left-color: #d98d88; }

    .admin-subscription-summary {
        position: relative;
        padding: 1rem 1.15rem;
        cursor: pointer;
        list-style: none;
        transition: background-color 140ms ease;
    }

    .admin-subscription-summary::-webkit-details-marker { display: none; }
    .admin-subscription-summary:hover { background: #f8fbf7; }
    .admin-subscription-entry[open] .admin-subscription-summary { background: #f4f9f2; }

    .admin-subscription-chevron {
        display: grid;
        place-items: center;
        width: 2rem;
        height: 2rem;
        border: 1px solid var(--admin-border);
        border-radius: 50%;
        background: #fff;
        color: var(--admin-green);
        transition: transform 200ms ease;
    }

    .admin-subscription-entry[open] .admin-subscription-chevron { transform: rotate(180deg); }

    .admin-subscription-summary-label {
        display: block;
        margin-bottom: 0.2rem;
        color: var(--admin-muted);
        font-size: 0.74rem;
        font-weight: 650;
    }

    .admin-note-warn { display: block; margin-top: 0.3rem; color: var(--admin-amber); font-size: 0.75rem; font-weight: 600; }

    /* ---------- Details ---------- */
    .admin-subscription-details {
        padding: 1.15rem;
        border-top: 1px solid #e7eee4;
        background: var(--admin-background);
    }

    .admin-detail-card {
        height: 100%;
        padding: 1rem;
        border: 1px solid var(--admin-border);
        border-radius: 0.75rem;
        background: #fff;
    }

    .admin-detail-card h3 {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.85rem;
        font-size: 0.9rem;
        font-weight: 700;
    }

    .admin-subscription-details ul { display: grid; gap: 0.55rem; padding: 0; margin: 0; list-style: none; }

    .admin-subscription-details li {
        padding: 0.7rem;
        border: 1px solid #edf0ec;
        border-radius: 0.6rem;
        background: #fbfcfa;
        overflow-wrap: anywhere;
    }

    .admin-subscription-details li.admin-detail-empty {
        border-style: dashed;
        background: transparent;
        color: var(--admin-muted);
        font-size: 0.85rem;
    }

    .admin-subscription-details code {
        padding: 0.05rem 0.35rem;
        border-radius: 0.25rem;
        background: #eef2ec;
        color: var(--admin-ink);
        font-size: 0.72rem;
        overflow-wrap: anywhere;
    }

    .admin-avatar {
        flex: none;
        display: grid;
        place-items: center;
        width: 2rem;
        height: 2rem;
        border-radius: 50%;
        background: var(--admin-green-soft);
        color: var(--admin-green);
        font-size: 0.8rem;
        font-weight: 700;
    }

    .admin-copy {
        padding: 0.2rem 0.6rem;
        border: 1px solid var(--admin-border);
        border-radius: 0.5rem;
        background: #fff;
        color: var(--admin-green);
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
    }

    .admin-copy:hover { background: var(--admin-green-soft); }

    /* ---------- Unassigned + empty ---------- */
    .admin-data-panel-heading {
        padding: 1.1rem 1.25rem;
        border-bottom: 1px solid #e8eee6;
    }

    .admin-unassigned-row { border-left: 3px solid #e8c98a; transition: background-color 140ms ease; }
    .admin-unassigned-row:hover { background: #fffcf5; }
    .admin-unassigned-row + .admin-unassigned-row { border-top: 1px solid #e8eee6; }

    .admin-empty-state { padding: 2rem 1.25rem; color: var(--admin-muted); text-align: center; }
    .admin-empty-state-title { margin-bottom: 0.25rem; color: var(--admin-ink); font-weight: 650; }

    @media (min-width: 992px) {
        .admin-subscription-head { display: grid; }
        .admin-subscription-summary-label { display: none; }
    }

    @media (max-width: 991.98px) {
        .admin-subscription-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .admin-subscription-chevron { position: absolute; top: 0.9rem; right: 0.9rem; }
        .admin-toolbar-actions { margin-left: 0; }
    }

    @media (max-width: 575.98px) {
        .admin-page-heading { padding: 1.1rem; }
        .admin-subscription-summary { gap: 0.85rem; padding: 0.9rem; }
        .admin-subscription-details { padding: 0.75rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-subscription-chevron, .admin-chip, .admin-subscription-summary, .admin-unassigned-row { transition: none; }
    }
    
    
.admin-subscription-stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.admin-subscription-stat-icon {
    width: 42px;
    height: 42px;
    min-width: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 11px;
    transition: transform .25s ease;
}

.admin-subscription-stat-icon svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}


/* Assignments - Green */
.stat-icon-green {
    background: #e8f7e5;
    color: #278a0e;
}

/* Active today - Blue */
.stat-icon-blue {
    background: #e8f1ff;
    color: #3478d4;
}

/* Feature overrides - Purple */
.stat-icon-purple {
    background: #f2eaff;
    color: #8854c7;
}

/* Without a plan - Orange */
.stat-icon-orange {
    background: #fff0df;
    color: #e38a25;
}

@media (max-width: 575.98px) {
    .admin-subscription-stat-icon {
        width: 35px
</style>
@endsection

@section('body')
@php
    $activePercent = $stats['total'] > 0 ? round($stats['active'] / $stats['total'] * 100) : 0;
    $unassignedCount = $unassigned_restaurants->count();
@endphp
<div class="admin-data-page">
    <main class="container-fluid px-3 px-md-4 py-4">
        <div class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-semibold mb-1">Subscriptions</h1>
                <p class="admin-data-muted mb-0">Review restaurant plans, account access, and temporary feature overrides.</p>
                @if ($unassignedCount > 0)
                    <a href="#unassigned-restaurants-heading" class="admin-attention-link">
                        {{ number_format($unassignedCount) }} {{ \Illuminate\Support\Str::plural('restaurant', $unassignedCount) }} still without a plan
                    </a>
                @endif
            </div>
            <a href="{{ route('admin.plans.index') }}" data-ajax-page class="btn btn-success px-3 py-2">
                Manage plans &amp; features <span class="ms-1" aria-hidden="true">&rarr;</span>
            </a>
        </div>

       
<section class="row g-3 mb-4" aria-label="Subscription totals">
    <div class="col-6 col-lg-3">
        <div class="admin-subscription-stat">
            <div class="admin-subscription-stat-top">
                <div class="admin-subscription-stat-label">Assignments</div>
                <span class="admin-subscription-stat-icon stat-icon-green">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                        <path d="M7 8h10M7 12h6M7 16h4"></path>
                    </svg>
                </span>
            </div>
            <div class="admin-subscription-stat-value">{{ number_format($stats['total']) }}</div>
            <div class="admin-subscription-stat-note">Subscriptions recorded</div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="admin-subscription-stat">
            <div class="admin-subscription-stat-top">
                <div class="admin-subscription-stat-label">Active today</div>
                <span class="admin-subscription-stat-icon stat-icon-blue">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="m8 12 2.5 2.5L16 9"></path>
                    </svg>
                </span>
            </div>
            <div class="admin-subscription-stat-value">{{ number_format($stats['active']) }}</div>
            <div class="admin-meter" role="img" aria-label="{{ $activePercent }}% of assignments are active"><span style="width: {{ $activePercent }}%"></span></div>
            <div class="admin-subscription-stat-note">{{ $activePercent }}% of all assignments</div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="admin-subscription-stat">
            <div class="admin-subscription-stat-top">
                <div class="admin-subscription-stat-label">Feature overrides</div>
                <span class="admin-subscription-stat-icon stat-icon-purple">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 3 14 9l6 3-6 3-2 6-2-6-6-3 6-3 2-6Z"></path>
                        <path d="M19 3v4M17 5h4M5 17v4M3 19h4"></path>
                    </svg>
                </span>
            </div>
            <div class="admin-subscription-stat-value">{{ number_format($stats['overrides']) }}</div>
            <div class="admin-subscription-stat-note">Temporary or custom access rules</div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="admin-subscription-stat {{ $unassignedCount > 0 ? 'admin-subscription-stat-warn' : '' }}">
            <div class="admin-subscription-stat-top">
                <div class="admin-subscription-stat-label">Without a plan</div>
                <span class="admin-subscription-stat-icon stat-icon-orange">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 7h7l2 2h9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"></path>
                        <path d="M12 12v4M12 18h.01"></path>
                    </svg>
                </span>
            </div>
            <div class="admin-subscription-stat-value">{{ number_format($unassignedCount) }}</div>
            <div class="admin-subscription-stat-note">{{ $unassignedCount > 0 ? 'Restaurants need an assignment' : 'Every restaurant is covered' }}</div>
        </div>
    </div>
</section>


        <section class="mb-5" aria-labelledby="subscription-list-heading">
            <div class="admin-section-heading">
                <div>
                    <h2 id="subscription-list-heading" class="h5 fw-semibold mb-1">All assignments</h2>
                    <p class="small admin-data-muted mb-0">Open a restaurant to inspect linked accounts, overrides, and assignment history.</p>
                </div>
                <span class="admin-count-chip" id="subscription-count" aria-live="polite">{{ number_format($subscriptions->count()) }} {{ \Illuminate\Support\Str::plural('assignment', $subscriptions->count()) }}</span>
            </div>

            @if ($subscriptions->isNotEmpty())
                <div class="admin-toolbar">
                    <div class="admin-search">
                        <svg width="15" height="15" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="7" cy="7" r="5"/><path d="m11 11 3.5 3.5"/></svg>
                        <label for="subscription-search" class="visually-hidden">Search subscriptions</label>
                        <input type="search" id="subscription-search" class="form-control" placeholder="Search restaurant, plan or account email" autocomplete="off">
                    </div>

                    <div class="admin-chip-group" role="group" aria-label="Filter by status">
                        <button type="button" class="admin-chip" data-filter="all" aria-pressed="true">All <span class="admin-chip-count" data-count></span></button>
                        <button type="button" class="admin-chip" data-filter="active" aria-pressed="false">Active <span class="admin-chip-count" data-count></span></button>
                        <button type="button" class="admin-chip" data-filter="scheduled" aria-pressed="false">Scheduled <span class="admin-chip-count" data-count></span></button>
                        <button type="button" class="admin-chip" data-filter="expired" aria-pressed="false">Expired <span class="admin-chip-count" data-count></span></button>
                    </div>

                    <div class="admin-toolbar-actions">
                        <button type="button" class="admin-link-button" id="expand-all">Expand all</button>
                        <button type="button" class="admin-link-button" id="collapse-all">Collapse all</button>
                    </div>
                </div>
            @endif

            <div class="admin-subscription-list">
                @if ($subscriptions->isNotEmpty())
                    <div class="admin-subscription-head admin-subscription-grid" aria-hidden="true">
                        <div>Restaurant</div>
                        <div>Plan</div>
                        <div>Price</div>
                        <div>Term</div>
                        <div>Status</div>
                        <div></div>
                    </div>
                @endif

                @forelse ($subscriptions as $subscription)
                    @php
                        $endsAt = $subscription->ends_at ? \Illuminate\Support\Carbon::parse($subscription->ends_at) : null;
                        $daysLeft = ($endsAt && $subscription->display_status === 'active')
                            ? (int) now()->startOfDay()->diffInDays($endsAt->copy()->startOfDay(), false)
                            : null;
                        $searchText = strtolower(implode(' ', array_filter([
                            $subscription->restaurant_name,
                            $subscription->tenant_id,
                            $subscription->plan_name_snapshot,
                            $subscription->plan_code,
                            $subscription->users->pluck('name')->implode(' '),
                            $subscription->users->pluck('email')->implode(' '),
                        ])));
                    @endphp
                    <details class="admin-subscription-entry" data-status="{{ $subscription->display_status }}" data-search="{{ $searchText }}">
                        <summary class="admin-subscription-summary admin-subscription-grid">
                            <div>
                                <span class="admin-subscription-summary-label">Restaurant</span>
                                <span class="fw-semibold">{{ $subscription->restaurant_name }}</span>
                                <span class="d-block small admin-data-muted font-monospace">{{ $subscription->tenant_id }}</span>
                            </div>
                            <div>
                                <span class="admin-subscription-summary-label">Plan</span>
                                <span>{{ $subscription->plan_name_snapshot }}</span>
                                <span class="d-block small admin-data-muted text-capitalize">{{ $subscription->billing_cycle_snapshot }}</span>
                            </div>
                            <div>
                                <span class="admin-subscription-summary-label">Price</span>
                                <span>{{ $subscription->currency }} {{ number_format($subscription->amount_paise_snapshot / 100, 2) }}</span>
                                <span class="d-block small admin-data-muted">Tax {{ $subscription->tax_mode_snapshot }}</span>
                            </div>
                            <div>
                                <span class="admin-subscription-summary-label">Term</span>
                                <span>{{ \Illuminate\Support\Carbon::parse($subscription->starts_at)->format('M j, Y') }}</span>
                                <span class="d-block small admin-data-muted">to {{ $endsAt ? $endsAt->format('M j, Y') : 'No expiry' }}</span>
                            </div>
                            <div>
                                <span class="admin-subscription-summary-label">Status</span>
                                <span @class([
                                    'admin-status-badge text-capitalize',
                                    'admin-status-active' => $subscription->display_status === 'active',
                                    'admin-status-scheduled' => $subscription->display_status === 'scheduled',
                                    'admin-status-expired' => $subscription->display_status === 'expired',
                                    'admin-status-neutral' => ! in_array($subscription->display_status, ['active', 'scheduled', 'expired'], true),
                                ])>{{ $subscription->display_status }}</span>
                                @if (! is_null($daysLeft) && $daysLeft >= 0 && $daysLeft <= 30)
                                    <span class="admin-note-warn">{{ $daysLeft === 0 ? 'Ends today' : 'Ends in '.$daysLeft.' '.\Illuminate\Support\Str::plural('day', $daysLeft) }}</span>
                                @endif
                                @if (! $subscription->plan_is_active)
                                    <span class="admin-note-warn">Catalog inactive</span>
                                @endif
                            </div>
                            <span class="admin-subscription-chevron" aria-hidden="true">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m4 6 4 4 4-4"/></svg>
                            </span>
                        </summary>

                        <div class="admin-subscription-details">
                            <div class="row g-3 g-lg-4">
                                <section class="col-12 col-lg-5" aria-label="Restaurant users">
                                    <div class="admin-detail-card">
                                        <h3><span>Linked accounts</span><span class="admin-count-chip">{{ $subscription->users->count() }}</span></h3>
                                        <ul>
                                        @forelse ($subscription->users as $user)
                                            <li class="d-flex gap-2">
                                                <span class="admin-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1)) }}</span>
                                                <div class="min-w-0">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="fw-semibold">{{ $user->name }}</span>
                                                        @if ($user->is_master_admin)
                                                            <span class="admin-account-badge">Platform admin</span>
                                                        @endif
                                                    </div>
                                                    <div class="small admin-data-muted">{{ $user->email }}</div>
                                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                                        @if ($user->email_verified_at)
                                                            <span class="admin-account-badge admin-account-badge-verified">Email verified</span>
                                                        @else
                                                            <span class="admin-account-badge admin-account-badge-unverified">Email not verified</span>
                                                        @endif
                                                        <span class="small admin-data-muted">Linked {{ \Illuminate\Support\Carbon::parse($user->linked_at)->format('M j, Y') }}</span>
                                                    </div>
                                                </div>
                                            </li>
                                        @empty
                                            <li class="admin-detail-empty">No linked accounts.</li>
                                        @endforelse
                                        </ul>
                                    </div>
                                </section>

                                <section class="col-12 col-lg-4" aria-label="Feature overrides">
                                    <div class="admin-detail-card">
                                        <h3><span>Feature overrides</span><span class="admin-count-chip">{{ $subscription->overrides->count() }}</span></h3>
                                        <ul>
                                        @forelse ($subscription->overrides as $override)
                                            <li>
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                    <span class="fw-semibold">{{ $override->name }}</span>
                                                    @if ($override->value === true)
                                                        <span class="admin-status-badge admin-status-active">Enabled</span>
                                                    @elseif ($override->value === false)
                                                        <span class="admin-status-badge admin-status-neutral">Disabled</span>
                                                    @elseif (is_int($override->value) || is_float($override->value))
                                                        <span class="admin-status-badge admin-status-scheduled">Limit: {{ $override->value }}</span>
                                                    @else
                                                        <span class="admin-status-badge admin-status-neutral">{{ is_scalar($override->value) ? $override->value : 'Custom value' }}</span>
                                                    @endif
                                                </div>
                                                <div class="small mt-1"><code>{{ $override->code }}</code></div>
                                                @if ($override->reason)
                                                    <div class="small admin-data-muted mt-2">{{ $override->reason }}</div>
                                                @endif
                                                @if ($override->starts_at || $override->ends_at || $override->granted_by_name)
                                                    <div class="small admin-data-muted mt-2">
                                                        @if ($override->starts_at)
                                                            From {{ \Illuminate\Support\Carbon::parse($override->starts_at)->format('M j, Y') }}
                                                        @endif
                                                        @if ($override->ends_at)
                                                            | Until {{ \Illuminate\Support\Carbon::parse($override->ends_at)->format('M j, Y') }}
                                                        @endif
                                                        @if ($override->granted_by_name)
                                                            | by {{ $override->granted_by_name }}
                                                        @endif
                                                    </div>
                                                @endif
                                            </li>
                                        @empty
                                            <li class="admin-detail-empty">No overrides.</li>
                                        @endforelse
                                        </ul>
                                    </div>
                                </section>

                                <section class="col-12 col-lg-3" aria-label="Subscription events">
                                    <div class="admin-detail-card">
                                        <h3>Assignment history</h3>
                                        @if ($subscription->event_summary)
                                            <div class="fs-5 fw-semibold">{{ number_format($subscription->event_summary->event_count) }} {{ \Illuminate\Support\Str::plural('event', $subscription->event_summary->event_count) }} <span class="small fw-normal admin-data-muted">recorded</span></div>
                                            <div class="small admin-data-muted">Latest {{ \Illuminate\Support\Carbon::parse($subscription->event_summary->last_event_at)->format('M j, Y g:i A') }}</div>
                                        @else
                                            <div class="small admin-data-muted">No events recorded.</div>
                                        @endif
                                        <div class="small admin-data-muted mt-3 pt-3 border-top">
                                            Plan {{ $subscription->plan_code }}
                                            <br>Assigned by {{ $subscription->assigned_by_name ?: 'System' }}
                                        </div>
                                        <button type="button" class="admin-copy mt-3" data-copy="{{ $subscription->tenant_id }}">Copy tenant ID</button>
                                    </div>
                                </section>
                            </div>
                        </div>
                    </details>
                @empty
                    <div class="admin-empty-state">
                        <div class="admin-empty-state-title">No subscriptions yet</div>
                        <div>When a plan is assigned to a restaurant, it will appear here.</div>
                    </div>
                @endforelse

                <div class="admin-empty-state" id="subscription-no-match" hidden>
                    <div class="admin-empty-state-title">No matching assignments</div>
                    <div>Try a different search or status filter.</div>
                </div>
            </div>
        </section>

        <section class="admin-data-panel" aria-labelledby="unassigned-restaurants-heading">
            <div class="admin-data-panel-heading">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h2 id="unassigned-restaurants-heading" class="h5 fw-semibold mb-1">Restaurants without a plan</h2>
                        <p class="small admin-data-muted mb-0">Open a restaurant to assign a plan.</p>
                    </div>
                    <span class="admin-count-chip">{{ number_format($unassignedCount) }} unassigned</span>
                </div>
            </div>
            @forelse ($unassigned_restaurants as $restaurant)
                <div class="admin-unassigned-row d-flex flex-wrap align-items-center justify-content-between gap-3 p-3">
                    <div>
                        <div class="fw-semibold">{{ $restaurant->name }}</div>
                        <div class="small admin-data-muted font-monospace">{{ $restaurant->id }}</div>
                    </div>
                    <div class="text-lg-end">
                        @forelse ($restaurant->users as $user)
                            <div class="small fw-semibold">{{ $user->name }}</div>
                            <div class="small admin-data-muted">{{ $user->email }}</div>
                        @empty
                            <span class="small admin-data-muted">No linked users</span>
                        @endforelse
                    </div>
                    <a href="{{ route('admin.restaurants.edit', $restaurant) }}" data-ajax-page class="btn btn-sm btn-outline-success">Open restaurant</a>
                </div>
            @empty
                <div class="admin-empty-state">
                    <div class="admin-empty-state-title">All restaurants have a plan</div>
                    <div>There are no unassigned restaurants to review.</div>
                </div>
            @endforelse
        </section>
    </main>
</div>

<script data-admin-page-script>
(function () {
    var root = document.querySelector('.admin-data-page');
    if (!root) return;

    var entries = Array.prototype.slice.call(root.querySelectorAll('.admin-subscription-entry'));
    var search = root.querySelector('#subscription-search');
    var chips = Array.prototype.slice.call(root.querySelectorAll('.admin-chip'));
    var counter = root.querySelector('#subscription-count');
    var noMatch = root.querySelector('#subscription-no-match');
    var filter = 'all';

    chips.forEach(function (chip) {
        var key = chip.getAttribute('data-filter');
        chip.querySelector('[data-count]').textContent = key === 'all'
            ? entries.length
            : entries.filter(function (e) { return e.getAttribute('data-status') === key; }).length;

        chip.addEventListener('click', function () {
            filter = key;
            chips.forEach(function (c) { c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
            apply();
        });
    });

    function apply() {
        var q = search ? search.value.trim().toLowerCase() : '';
        var shown = 0;
        entries.forEach(function (entry) {
            var ok = (filter === 'all' || entry.getAttribute('data-status') === filter)
                && (!q || entry.getAttribute('data-search').indexOf(q) !== -1);
            entry.hidden = !ok;
            if (ok) shown++;
        });
        if (counter && entries.length) {
            counter.textContent = shown === entries.length
                ? entries.length + (entries.length === 1 ? ' assignment' : ' assignments')
                : shown + ' of ' + entries.length;
        }
        if (noMatch) noMatch.hidden = shown !== 0 || entries.length === 0;
    }

    if (search) search.addEventListener('input', apply);

    function setAll(open) { entries.forEach(function (e) { if (!e.hidden) e.open = open; }); }
    var expand = root.querySelector('#expand-all');
    var collapse = root.querySelector('#collapse-all');
    if (expand) expand.addEventListener('click', function () { setAll(true); });
    if (collapse) collapse.addEventListener('click', function () { setAll(false); });

    root.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-copy]');
        if (!btn || !navigator.clipboard) return;
        navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () {
            var label = btn.textContent;
            btn.textContent = 'Copied';
            setTimeout(function () { btn.textContent = label; }, 1500);
        });
    });
})();
</script>
@endsection