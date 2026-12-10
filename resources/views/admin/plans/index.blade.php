@extends('layouts.admin')

@section('title', 'Plans and features')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<style>
    .admin-data-page {
        --admin-ink: #243024;
        --admin-muted: #717a71;
        --admin-border: #e1e8df;
        --admin-green: #26751d;
        --admin-green-soft: #edf7eb;
        --admin-background: #f7f9f6;
        --admin-shadow: 0 0.25rem 1rem rgb(28 54 28 / 4%);
        color: var(--admin-ink);
    }

    .admin-data-muted { color: var(--admin-muted); }

    .admin-data-page :focus-visible {
        outline: 3px solid rgb(38 117 29 / 25%);
        outline-offset: 2px;
    }
      .admin-plan-table tr td {
          font-size: 14px;
      }
    .admin-data-panel,
    .admin-plan-section {
        border: 1px solid var(--admin-border);
        border-radius: 0.85rem;
        background: #fff;
        box-shadow: var(--admin-shadow);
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

    .admin-section-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    /* ---------- Chips ---------- */
    .admin-count-chip,
    .admin-state-chip,
    .admin-type-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.28rem 0.65rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 650;
        line-height: 1.2;
        white-space: nowrap;
    }

    .admin-count-chip { border-color: var(--admin-border); background: #fff; color: #566156; }
    .admin-state-chip-active { border-color: #cde8c8; background: #edf8eb; color: #216a19; }
    .admin-state-chip-inactive,
    .admin-type-chip-boolean { border-color: #e3e7e1; background: #f6f7f5; color: #596259; }
    .admin-type-chip-limit { border-color: #d3e2f5; background: #f0f6ff; color: #315f96; }

    /* ---------- Plans ---------- */
    .admin-plan-section { overflow: hidden; }

    .admin-plan-heading,
    .admin-data-panel-heading {
        padding: 1.05rem 1.25rem;
        border-bottom: 1px solid #e8eee6;
    }

    .admin-plan-heading { background: linear-gradient(110deg, #fff, #fbfdf9); }
    .admin-plan-heading h2 { letter-spacing: -0.02em; }

    .admin-plan-table { min-width: 46rem; }

    .admin-plan-table th,
    .admin-feature-catalog th {
        background: var(--admin-background);
        color: #697369;
        font-size: 0.78rem;
        font-weight: 650;
    }

    .admin-plan-table th,
    .admin-plan-table td { padding: 0.75rem 0.9rem; vertical-align: middle; }
    .admin-plan-table tbody tr:last-child td { border-bottom: 0; }
    .admin-plan-table tbody tr:hover,
    .admin-feature-catalog tbody tr:hover { background: #fbfdf9; }

    .admin-feature-catalog { min-width: 52rem; }
    .admin-feature-catalog td,
    .admin-feature-catalog th { padding: 0.85rem 0.9rem; vertical-align: middle; }

    .admin-feature-description { max-width: 32rem; color: var(--admin-muted); font-size: 0.82rem; }

    .admin-link-button {
        padding: 0;
        border: 0;
        background: none;
        color: var(--admin-green);
        font-size: 0.85rem;
        font-weight: 650;
        text-align: left;
        cursor: pointer;
    }

    .admin-link-button:hover { text-decoration: underline; }

    .admin-empty-state { padding: 2rem 1.25rem; color: var(--admin-muted); text-align: center; }
    .admin-empty-state-title { margin-bottom: 0.25rem; color: var(--admin-ink); font-weight: 650; }

    .admin-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.9rem 1.25rem;
        border-bottom: 1px solid #e8eee6;
        background: #fbfdf9;
    }

    .admin-search { flex: 1 1 14rem; max-width: 22rem; }
    .admin-search .form-control { border-radius: 0.65rem; border-color: var(--admin-border); }
    .admin-search .form-control:focus { border-color: var(--admin-green); box-shadow: 0 0 0 0.2rem rgb(38 117 29 / 15%); }

    /* ---------- Modals (native <dialog>) ---------- */
    .admin-modal {
        width: min(46rem, calc(100% - 1.5rem));
        max-height: calc(100vh - 2rem);
        padding: 0;
        border: 1px solid var(--admin-border);
        border-radius: 1rem;
        background: #fff;
        color: var(--admin-ink);
        box-shadow: 0 1.5rem 4rem rgb(20 40 20 / 25%);
    }

    .admin-modal-lg { width: min(62rem, calc(100% - 1.5rem)); }
    .admin-modal-sm { width: min(34rem, calc(100% - 1.5rem)); }

    .admin-modal[open] {
        display: flex;
        flex-direction: column;
        animation: admin-modal-in 160ms ease-out;
    }

    .admin-modal::backdrop { background: rgb(20 35 20 / 45%); }

    @keyframes admin-modal-in {
        from { opacity: 0; transform: translateY(0.6rem) scale(0.985); }
        to { opacity: 1; transform: none; }
    }

    .admin-modal-form { display: flex; flex-direction: column; min-height: 0; margin: 0; }

    .admin-modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.1rem 1.35rem;
        border-bottom: 1px solid #e8eee6;
        background: linear-gradient(110deg, #fff, #f6fbf4);
    }

    .admin-modal-header h2 { margin: 0; font-size: 1.15rem; font-weight: 700; letter-spacing: -0.02em; }
    .admin-modal-header p { margin: 0.2rem 0 0; color: var(--admin-muted); font-size: 0.85rem; }

    .admin-modal-close {
        flex: none;
        display: grid;
        place-items: center;
        width: 2rem;
        height: 2rem;
        border: 1px solid var(--admin-border);
        border-radius: 50%;
        background: #fff;
        color: var(--admin-muted);
        cursor: pointer;
    }

    .admin-modal-close:hover { background: var(--admin-green-soft); color: var(--admin-green); }

    .admin-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        padding: 1.25rem 1.35rem;
        overflow-y: auto;
        background: #fff;
    }

    .admin-modal-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 0.6rem;
        padding: 0.9rem 1.35rem;
        border-top: 1px solid #e8eee6;
        background: var(--admin-background);
    }

    .admin-modal-footer .admin-modal-footnote { margin-right: auto; color: var(--admin-muted); font-size: 0.8rem; }

    .admin-form-section + .admin-form-section { margin-top: 1.5rem; }

    .admin-form-section > h3 { margin-bottom: 0.15rem; font-size: 0.95rem; font-weight: 700; }
    .admin-form-section > p { margin-bottom: 0.75rem; color: var(--admin-muted); font-size: 0.82rem; }

    .admin-price-card {
        height: 100%;
        padding: 0.9rem;
        border: 1px solid var(--admin-border);
        border-radius: 0.75rem;
        background: var(--admin-background);
    }

    .admin-price-card h4 { margin-bottom: 0.15rem; font-size: 0.9rem; font-weight: 700; }

    .admin-note {
        padding: 0.8rem 1rem;
        border: 1px solid #dfeadd;
        border-radius: 0.65rem;
        background: #f2f8f0;
        color: #526052;
        font-size: 0.82rem;
    }

    .admin-danger-zone {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem 1rem;
        margin-top: 1.5rem;
        padding: 1rem;
        border: 1px solid #f1d4d2;
        border-radius: 0.7rem;
        background: #fff8f7;
    }

    .admin-danger-zone h3 {
        margin-bottom: 0.2rem;
        color: #873a35;
        font-size: 0.88rem;
        font-weight: 700;
    }

    .admin-danger-zone p {
        max-width: 42rem;
        margin-bottom: 0;
        color: #755c5a;
        font-size: 0.78rem;
    }

    .admin-modal .form-control:focus,
    .admin-modal .form-select:focus {
        border-color: var(--admin-green);
        box-shadow: 0 0 0 0.2rem rgb(38 117 29 / 15%);
    }

    .admin-modal .form-check-input:checked { border-color: var(--admin-green); background-color: var(--admin-green); }

    .admin-entitlement-editor { border: 1px solid var(--admin-border); border-radius: 0.7rem; background: #fff; }

    .admin-entitlement-editor-heading {
        position: sticky;
        z-index: 1;
        top: -1.25rem;
        border-bottom: 1px solid var(--admin-border);
        border-radius: 0.7rem 0.7rem 0 0;
        background: var(--admin-background);
    }

    .admin-entitlement-row + .admin-entitlement-row { border-top: 1px solid #edf0ec; }
    .admin-entitlement-row:hover { background: #fbfdf9; }
    .admin-entitlement-row[hidden] { display: none; }

    .admin-entitlement-feature-code { display: block; margin-top: 0.15rem; color: var(--admin-muted); font-size: 0.72rem; overflow-wrap: anywhere; }

    .admin-entitlement-cycle-label { display: none; margin-bottom: 0.3rem; color: var(--admin-muted); font-size: 0.74rem; font-weight: 650; }

    .admin-plan-entitlement-detail {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.3rem 0.75rem;
        padding: 0.65rem 0;
        border-bottom: 1px solid #edf0ec;
    }

    .admin-plan-entitlement-detail:last-child { border-bottom: 0; }

    .admin-plan-entitlement-detail code,
    .admin-feature-catalog code,
    .admin-modal code { color: var(--admin-muted); font-size: 0.74rem; overflow-wrap: anywhere; }

    @media (max-width: 767.98px) {
        .admin-entitlement-editor-heading { display: none !important; }
        .admin-entitlement-row { padding-top: 0.85rem !important; padding-bottom: 0.85rem !important; }
        .admin-entitlement-cycle-label { display: block; }
        .admin-entitlement-row .col-12 + .col-12 { margin-top: 0.6rem; }
    }

    @media (max-width: 575.98px) {
        .admin-page-heading { padding: 1.1rem; }
        .admin-modal { width: calc(100% - 0.75rem); max-height: calc(100vh - 0.75rem); border-radius: 0.85rem; }
        .admin-modal-header, .admin-modal-body, .admin-modal-footer { padding-left: 1rem; padding-right: 1rem; }
        .admin-modal-footer .btn { flex: 1 1 auto; }
    }

    @media (prefers-reduced-motion: reduce) {
        .admin-modal[open] { animation: none; }
    }
</style>
@endsection

@section('body')
@php
    $modalClose = '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m3 3 10 10M13 3 3 13"/></svg>';
@endphp
<div class="admin-data-page" data-has-errors="{{ $errors->any() ? '1' : '0' }}">
    <main class="container-fluid px-3 px-md-4 py-4">
        <div class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-semibold mb-1">Plans &amp; features</h1>
                <p class="admin-data-muted mb-2">Set pricing, compare access, and manage the feature catalog.</p>
                <div class="d-flex flex-wrap gap-2" aria-label="Catalog totals">
                    <span class="admin-count-chip">{{ number_format($plans->count()) }} {{ \Illuminate\Support\Str::plural('plan', $plans->count()) }}</span>
                    <span class="admin-count-chip">{{ number_format($features->count()) }} {{ \Illuminate\Support\Str::plural('feature', $features->count()) }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-success px-3 py-2" data-modal-open="add-feature-modal">Add feature</button>
                <button type="button" class="btn btn-success px-3 py-2" data-modal-open="create-plan-modal">Create plan <span aria-hidden="true">+</span></button>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger admin-errors" role="alert">
                <div class="fw-semibold">Please review the subscription catalog details.</div>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ================= Plan catalog ================= --}}
        <section class="mb-4" aria-label="Subscription plans">
            <div class="admin-section-heading">
                <div>
                    <h2 class="h5 fw-semibold mb-1">Plan catalog</h2>
                    <p class="small admin-data-muted mb-0">Update plans and apply changes instantly to existing subscribers.</p>
                </div>
                <span class="admin-count-chip">{{ number_format($plans->count()) }} configured</span>
            </div>
            <div class="d-grid gap-3">
                @forelse ($plans as $plan)
                    @php
                        $currentMonthly = $plan->prices->firstWhere('billing_cycle', 'monthly');
                        $currentYearly = $plan->prices->firstWhere('billing_cycle', 'yearly');
                    @endphp
                    <section class="admin-plan-section" aria-labelledby="plan-{{ $plan->id }}-heading">
                        <div class="admin-plan-heading d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex flex-wrap align-items-baseline gap-2">
                                <h2 id="plan-{{ $plan->id }}-heading" class="h5 fw-semibold mb-0">{{ $plan->name }}</h2>
                                <code class="small">{{ $plan->code }}</code>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="admin-state-chip {{ $plan->is_active ? 'admin-state-chip-active' : 'admin-state-chip-inactive' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                                <span class="admin-state-chip {{ $plan->is_selectable ? 'admin-state-chip-active' : 'admin-state-chip-inactive' }}">
                                    {{ $plan->is_selectable ? 'Available to assign' : 'Not available to assign' }}
                                </span>
                                <button type="button" class="btn btn-sm btn-success ms-1" data-modal-open="edit-plan-{{ $plan->id }}">Edit pricing &amp; access</button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table mb-0 admin-plan-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Billing</th>
                                        <th scope="col">Price</th>
                                        <th scope="col">Tax</th>
                                        <th scope="col">Availability</th>
                                        <th scope="col">Entitlements</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($plan->prices as $price)
                                        @php $accessModal = 'access-'.$plan->id.'-'.$price->billing_cycle; @endphp
                                        <tr>
                                            <td class="text-capitalize">{{ $price->billing_cycle }}</td>
                                            <td class="fw-semibold">{{ $price->currency }} {{ number_format($price->amount_paise / 100, 2) }}</td>
                                            <td class="text-capitalize">{{ $price->tax_mode }}</td>
                                            <td>
                                                @if ($plan->is_active && $price->is_active)
                                                    <span class="admin-state-chip admin-state-chip-active">Available</span>
                                                @else
                                                    <span class="admin-state-chip admin-state-chip-inactive">Inactive</span>
                                                @endif
                                            </td>
                                            <td>
                                                <button type="button" class="admin-link-button" data-modal-open="{{ $accessModal }}">
                                                    View access
                                                    <span class="admin-data-muted fw-normal">· {{ $price->enabled_features_count }} of {{ $price->entitlements->count() }} enabled</span>
                                                </button>

                                                <dialog class="admin-modal" id="{{ $accessModal }}" aria-labelledby="{{ $accessModal }}-title">
                                                    <div class="admin-modal-header">
                                                        <div>
                                                            <h2 id="{{ $accessModal }}-title">{{ $plan->name }} · <span class="text-capitalize">{{ $price->billing_cycle }}</span> access</h2>
                                                            <p>{{ $price->currency }} {{ number_format($price->amount_paise / 100, 2) }}</p>
                                                        </div>
                                                        <button type="button" class="admin-modal-close" data-modal-close aria-label="Close">{!! $modalClose !!}</button>
                                                    </div>
                                                    <div class="admin-modal-body">
                                                        @forelse ($price->entitlements as $entitlement)
                                                            <div class="admin-plan-entitlement-detail">
                                                                <div>
                                                                    <div class="fw-medium">{{ $entitlement->name }}</div>
                                                                    <code>{{ $entitlement->code }}</code>
                                                                </div>
                                                                <div>
                                                                    @if (! $entitlement->feature_is_active)
                                                                        <span class="admin-state-chip admin-state-chip-inactive">Feature inactive</span>
                                                                    @elseif ($entitlement->value === true)
                                                                        <span class="admin-state-chip admin-state-chip-active">{{ $entitlement->entitlement_type === 'limit' ? 'Unlimited' : 'Enabled' }}</span>
                                                                    @elseif ($entitlement->value === false)
                                                                        <span class="admin-state-chip admin-state-chip-inactive">{{ $entitlement->entitlement_type === 'limit' ? 'Base allowance' : 'Disabled' }}</span>
                                                                    @elseif (is_int($entitlement->value))
                                                                        <span class="admin-state-chip admin-type-chip-limit">Up to {{ number_format($entitlement->value) }}</span>
                                                                    @else
                                                                        <span class="admin-state-chip admin-state-chip-inactive">{{ is_scalar($entitlement->value) ? $entitlement->value : json_encode($entitlement->value) }}</span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @empty
                                                            <div class="admin-empty-state">No entitlements recorded.</div>
                                                        @endforelse
                                                    </div>
                                                    <div class="admin-modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary" data-modal-close>Close</button>
                                                    </div>
                                                </dialog>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="admin-data-muted">No prices configured.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <form id="delete-plan-{{ $plan->id }}" method="POST" action="{{ route('admin.plans.destroy', $plan->id) }}" class="d-none" onsubmit="return confirm('Permanently delete this plan and its prices? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                        </form>

                        {{-- Edit plan modal --}}
                        <dialog class="admin-modal admin-modal-lg" id="edit-plan-{{ $plan->id }}" aria-labelledby="edit-plan-{{ $plan->id }}-title">
                            <div class="admin-modal-header">
                                <div>
                                    <h2 id="edit-plan-{{ $plan->id }}-title">Edit {{ $plan->name }}</h2>
                                    <p>Update pricing and feature access for this plan.</p>
                                </div>
                                <button type="button" class="admin-modal-close" data-modal-close aria-label="Close">{!! $modalClose !!}</button>
                            </div>
                            <form method="POST" action="{{ route('admin.plans.update', $plan->id) }}" class="admin-modal-form">
                                @csrf
                                @method('PUT')
                                <div class="admin-modal-body">
                                    <div class="admin-note mb-4">
                                        Feature and limit changes apply immediately to current subscribers. Their assigned price snapshots remain unchanged.
                                    </div>

                                    <div class="admin-form-section">
                                        <h3>Plan details</h3>
                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" for="plan-{{ $plan->id }}-name">Plan name</label>
                                                <input class="form-control" id="plan-{{ $plan->id }}-name" name="name" maxlength="120" required value="{{ $plan->name }}">
                                                <div class="form-text">Code: <code>{{ $plan->code }}</code> (cannot be changed)</div>
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label" for="plan-{{ $plan->id }}-order">Display order</label>
                                                <input class="form-control" id="plan-{{ $plan->id }}-order" type="number" name="display_order" min="0" max="65535" required value="{{ $plan->display_order }}">
                                            </div>
                                            <div class="col-12 col-md-4 d-flex align-items-end gap-3 pb-1">
                                                <label class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($plan->is_active)>
                                                    <span class="form-check-label">Active</span>
                                                </label>
                                                <label class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="is_selectable" value="1" @checked($plan->is_selectable)>
                                                    <span class="form-check-label">Selectable</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="admin-form-section">
                                        <h3>Pricing</h3>
                                        <p>Leave an amount blank to disable that billing option for new assignments.</p>
                                        <div class="row g-3">
                                            @foreach (['monthly' => ['Monthly', $currentMonthly], 'yearly' => ['Yearly', $currentYearly]] as $cycle => [$label, $price])
                                                <div class="col-12 col-lg-6">
                                                    <div class="admin-price-card">
                                                        <h4>{{ $label }} price</h4>
                                                        <div class="row g-2 mt-1">
                                                            <div class="col-6">
                                                                <label class="form-label small" for="plan-{{ $plan->id }}-{{ $cycle }}-amount">Amount</label>
                                                                <input class="form-control" id="plan-{{ $plan->id }}-{{ $cycle }}-amount" type="number" name="prices[{{ $cycle }}][amount]" min="0" max="42949672.95" step="0.01" value="{{ $price ? number_format($price->amount_paise / 100, 2, '.', '') : '' }}">
                                                            </div>
                                                            <div class="col-3">
                                                                <label class="form-label small" for="plan-{{ $plan->id }}-{{ $cycle }}-currency">Currency</label>
                                                                <input class="form-control text-uppercase" id="plan-{{ $plan->id }}-{{ $cycle }}-currency" name="prices[{{ $cycle }}][currency]" maxlength="3" value="{{ $price->currency ?? 'INR' }}">
                                                            </div>
                                                            <div class="col-3">
                                                                <label class="form-label small" for="plan-{{ $plan->id }}-{{ $cycle }}-tax">Tax</label>
                                                                <select class="form-select" id="plan-{{ $plan->id }}-{{ $cycle }}-tax" name="prices[{{ $cycle }}][tax_mode]">
                                                                    <option value="exclusive" @selected(($price->tax_mode ?? 'exclusive') === 'exclusive')>Excl.</option>
                                                                    <option value="inclusive" @selected(($price->tax_mode ?? 'exclusive') === 'inclusive')>Incl.</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    @if ($activeFeatures->isNotEmpty())
                                        <div class="admin-form-section">
                                            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-2">
                                                <div>
                                                    <h3 class="mb-1">Feature access by billing cycle</h3>
                                                    <p class="mb-0">For limits, choose the base allowance, a maximum total, or unlimited access. Changes apply to new subscriptions.</p>
                                                </div>
                                                <div style="min-width: 14rem;">
                                                    <label class="visually-hidden" for="plan-{{ $plan->id }}-feature-filter">Filter features</label>
                                                    <input type="search" class="form-control form-control-sm" id="plan-{{ $plan->id }}-feature-filter" placeholder="Filter features" data-filter-rows autocomplete="off">
                                                </div>
                                            </div>
                                            <div class="admin-entitlement-editor">
                                                <div class="admin-entitlement-editor-heading row g-0 px-3 py-2 small fw-semibold">
                                                    <div class="col-6">Feature</div>
                                                    <div class="col-3">Monthly</div>
                                                    <div class="col-3">Yearly</div>
                                                </div>
                                                @foreach ($activeFeatures as $feature)
                                                    @php
                                                        $monthlyEntitlement = $currentMonthly?->entitlements->firstWhere('code', $feature->code);
                                                        $yearlyEntitlement = $currentYearly?->entitlements->firstWhere('code', $feature->code);
                                                    @endphp
                                                    <div class="admin-entitlement-row row g-0 align-items-center px-3 py-2" data-name="{{ strtolower($feature->name.' '.$feature->code) }}">
                                                        <div class="col-12 col-md-6 mb-2 mb-md-0">
                                                            <span class="fw-medium">{{ $feature->name }}</span>
                                                            <code class="admin-entitlement-feature-code">{{ $feature->code }}</code>
                                                        </div>
                                                        @foreach ([
                                                            'monthly' => $monthlyEntitlement?->value,
                                                            'yearly' => $yearlyEntitlement?->value,
                                                        ] as $cycle => $value)
                                                            <div class="col-12 col-md-3 pe-md-2">
                                                                <span class="admin-entitlement-cycle-label">{{ ucfirst($cycle) }}</span>
                                                                @if ($feature->entitlement_type === 'limit')
                                                                    <label class="visually-hidden" for="plan-{{ $plan->id }}-{{ $cycle }}-feature-{{ $feature->id }}">Limit for {{ $feature->name }} {{ $cycle }}</label>
                                                                    <select class="form-select form-select-sm mb-1" data-limit-mode id="plan-{{ $plan->id }}-{{ $cycle }}-feature-{{ $feature->id }}" name="entitlements[{{ $cycle }}][{{ $feature->id }}][mode]">
                                                                        <option value="base" @selected($value === false || $value === null)>Base allowance</option>
                                                                        <option value="limited" @selected(is_int($value))>Set maximum</option>
                                                                        <option value="unlimited" @selected($value === true)>Unlimited</option>
                                                                    </select>
                                                                    <input class="form-control form-control-sm" type="number" data-limit-input name="entitlements[{{ $cycle }}][{{ $feature->id }}][limit]" min="1" max="65535" value="{{ is_int($value) ? $value : 1 }}" aria-label="Maximum {{ $feature->name }} for {{ $cycle }}" @if (! is_int($value)) hidden @endif>
                                                                @else
                                                                    <label class="form-check mb-0">
                                                                        <input class="form-check-input" type="checkbox" name="entitlements[{{ $cycle }}][{{ $feature->id }}][enabled]" value="1" aria-label="Enable {{ $feature->name }} for {{ $cycle }}" @checked($value === true)>
                                                                        <span class="form-check-label small">Enabled</span>
                                                                    </label>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endforeach
                                                <div class="admin-empty-state" data-filter-empty hidden>No features match your filter.</div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="admin-danger-zone">
                                    <div>
                                        <h3>Delete this plan</h3>
                                        <p>Deletion removes this plan and its prices. Plans with any subscription history cannot be deleted; deactivate those plans instead.</p>
                                    </div>
                                    <button type="submit" form="delete-plan-{{ $plan->id }}" class="btn btn-outline-danger">Delete plan</button>
                                </div>
                                <div class="admin-modal-footer">
                                    <span class="admin-modal-footnote">Changes apply when saved</span>
                                    <button type="button" class="btn btn-outline-secondary" data-modal-close>Cancel</button>
                                    <button class="btn btn-success px-3" type="submit" data-saving="Saving…">Save changes</button>
                                </div>
                            </form>
                        </dialog>
                    </section>
                @empty
                    <div class="admin-data-panel admin-empty-state">
                        <div class="admin-empty-state-title">No plans configured</div>
                        <div class="mb-3">Create a plan to begin assigning prices and feature access.</div>
                        <button type="button" class="btn btn-success" data-modal-open="create-plan-modal">Create your first plan</button>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- ================= Feature catalog ================= --}}
        <section class="admin-data-panel" aria-labelledby="feature-catalog-heading">
            <div class="admin-data-panel-heading d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h2 id="feature-catalog-heading" class="h5 fw-bold mb-1">Feature catalog</h2>
                    <p class="small admin-data-muted mb-0">Features use on/off toggles or numeric limits. New codes require an application check to enforce access.</p>
                </div>
                <button type="button" class="btn btn-success btn-sm px-3" data-modal-open="add-feature-modal">Add feature</button>
            </div>

            @if ($features->isNotEmpty())
                <div class="admin-toolbar">
                    <div class="admin-search">
                        <label class="visually-hidden" for="feature-table-search">Search features</label>
                        <input type="search" id="feature-table-search" class="form-control form-control-sm" placeholder="Search by name, code or category" autocomplete="off">
                    </div>
                    <span class="small admin-data-muted" id="feature-table-count" aria-live="polite">{{ number_format($features->count()) }} {{ \Illuminate\Support\Str::plural('feature', $features->count()) }}</span>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table align-middle mb-0 admin-feature-catalog">
                    <thead>
                        <tr>
                            <th scope="col">Feature</th>
                            <th scope="col">Category</th>
                            <th scope="col">Access type</th>
                            <th scope="col">Status</th>
                            <th scope="col">Description</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="feature-table-body">
                        @forelse ($features as $feature)
                            <tr data-search="{{ strtolower($feature->name.' '.$feature->code.' '.$feature->category) }}">
                                <td>
                                    <div class="fw-semibold">{{ $feature->name }}</div>
                                    <code>{{ $feature->code }}</code>
                                </td>
                                <td><span class="admin-count-chip">{{ $feature->category }}</span></td>
                                <td>
                                    <span class="admin-type-chip {{ $feature->entitlement_type === 'limit' ? 'admin-type-chip-limit' : 'admin-type-chip-boolean' }}">
                                        {{ $feature->entitlement_type === 'limit' ? 'Numeric limit' : 'On / off' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="admin-state-chip {{ $feature->is_active ? 'admin-state-chip-active' : 'admin-state-chip-inactive' }}">{{ $feature->is_active ? 'Active' : 'Inactive' }}</span>
                                </td>
                                <td><div class="admin-feature-description">{{ $feature->description ?: 'No description provided.' }}</div></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-success" data-modal-open="edit-feature-{{ $feature->id }}">
                                        
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" stroke-linejoin="round"
                                         aria-hidden="true">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>
                                    </svg>
                                    </button>
                                    
                                    <form method="POST" action="{{ route('admin.features.destroy', $feature->id) }}" class="d-inline" onsubmit="return confirm('Permanently delete this feature? Its plan access settings and tenant overrides will also be removed. This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" stroke-linejoin="round"
                                         aria-hidden="true">
                                        <path d="M3 6h18"/>
                                        <path d="M8 6V4h8v2"/>
                                        <path d="m19 6-1 14H6L5 6"/>
                                        <path d="M10 11v5M14 11v5"/>
                                    </svg>
                                    </button>
                                    
                                    </form>

                                    <dialog class="admin-modal admin-modal-sm text-start" id="edit-feature-{{ $feature->id }}" aria-labelledby="edit-feature-{{ $feature->id }}-title">
                                        <div class="admin-modal-header">
                                            <div>
                                                <h2 id="edit-feature-{{ $feature->id }}-title">Edit feature</h2>
                                                <p><code>{{ $feature->code }}</code></p>
                                            </div>
                                            <button type="button" class="admin-modal-close" data-modal-close aria-label="Close">{!! $modalClose !!}</button>
                                        </div>
                                        <form method="POST" action="{{ route('admin.features.update', $feature->id) }}" class="admin-modal-form">
                                            @csrf
                                            @method('PUT')
                                            <div class="admin-modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label" for="feature-{{ $feature->id }}-name">Name</label>
                                                    <input class="form-control" id="feature-{{ $feature->id }}-name" name="name" maxlength="160" required value="{{ $feature->name }}">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label" for="feature-{{ $feature->id }}-category">Category</label>
                                                    <input class="form-control" id="feature-{{ $feature->id }}-category" name="category" maxlength="80" required value="{{ $feature->category }}">
                                                </div>
                                                <div class="admin-note mb-3">
                                                    Access type: <strong>{{ $feature->entitlement_type === 'limit' ? 'Numeric limit' : 'On / off' }}</strong>. It is fixed after creation.
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label" for="feature-{{ $feature->id }}-description">Description</label>
                                                    <textarea class="form-control" id="feature-{{ $feature->id }}-description" name="description" maxlength="2000" rows="3">{{ $feature->description }}</textarea>
                                                </div>
                                                <label class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($feature->is_active)>
                                                    <span class="form-check-label">Active and available in plan editors</span>
                                                </label>
                                            </div>
                                            <div class="admin-modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-modal-close>Cancel</button>
                                                <button class="btn btn-success px-3" type="submit" data-saving="Saving…">Save feature</button>
                                            </div>
                                        </form>
                                    </dialog>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-4 text-center admin-data-muted">No features are configured.</td></tr>
                        @endforelse
                        <tr id="feature-table-empty" hidden><td colspan="6" class="p-4 text-center admin-data-muted">No features match your search.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    {{-- ================= Create plan modal ================= --}}
    <dialog class="admin-modal admin-modal-lg" id="create-plan-modal" aria-labelledby="create-plan-title">
        <div class="admin-modal-header">
            <div>
                <h2 id="create-plan-title">Create a plan</h2>
                <p>Enter a name, a unique code, and at least one billing price. Feature access is set afterwards with “Edit pricing &amp; access”.</p>
            </div>
            <button type="button" class="admin-modal-close" data-modal-close aria-label="Close">{!! $modalClose !!}</button>
        </div>
        <form method="POST" action="{{ route('admin.plans.store') }}" class="admin-modal-form">
            @csrf
            <div class="admin-modal-body">
                <div class="admin-form-section">
                    <h3>Plan details</h3>
                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label class="form-label" for="new-plan-name">Plan name</label>
                            <input class="form-control" id="new-plan-name" name="name" maxlength="120" required value="{{ old('name') }}">
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label" for="new-plan-code">Plan code</label>
                            <input class="form-control" id="new-plan-code" name="code" maxlength="60" pattern="[a-z0-9][a-z0-9_-]*" required value="{{ old('code') }}">
                            <div class="form-text">Lowercase letters, numbers, underscores, and hyphens.</div>
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label" for="new-plan-order">Display order</label>
                            <input class="form-control" id="new-plan-order" type="number" name="display_order" min="0" max="65535" required value="{{ old('display_order', 0) }}">
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-3">
                            <label class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                                <span class="form-check-label">Active</span>
                            </label>
                            <label class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="is_selectable" value="1" checked>
                                <span class="form-check-label">Available for selection</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="admin-form-section">
                    <h3>Pricing</h3>
                    <p>Leave an amount blank if that billing option is not offered.</p>
                    <div class="row g-3">
                        @foreach (['monthly' => 'Monthly', 'yearly' => 'Yearly'] as $cycle => $label)
                            <div class="col-12 col-lg-6">
                                <div class="admin-price-card">
                                    <h4>{{ $label }} price</h4>
                                    <div class="row g-2 mt-1">
                                        <div class="col-6">
                                            <label class="form-label small" for="new-{{ $cycle }}-amount">Amount</label>
                                            <input class="form-control" id="new-{{ $cycle }}-amount" type="number" name="prices[{{ $cycle }}][amount]" min="0" max="42949672.95" step="0.01" value="{{ old("prices.{$cycle}.amount") }}">
                                        </div>
                                        <div class="col-3">
                                            <label class="form-label small" for="new-{{ $cycle }}-currency">Currency</label>
                                            <input class="form-control text-uppercase" id="new-{{ $cycle }}-currency" name="prices[{{ $cycle }}][currency]" maxlength="3" value="{{ old("prices.{$cycle}.currency", 'INR') }}">
                                        </div>
                                        <div class="col-3">
                                            <label class="form-label small" for="new-{{ $cycle }}-tax">Tax</label>
                                            <select class="form-select" id="new-{{ $cycle }}-tax" name="prices[{{ $cycle }}][tax_mode]">
                                                <option value="exclusive" selected>Excl.</option>
                                                <option value="inclusive">Incl.</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Cancel</button>
                <button class="btn btn-success px-3" type="submit" data-saving="Creating…">Create plan</button>
            </div>
        </form>
    </dialog>

    {{-- ================= Add feature modal ================= --}}
    <dialog class="admin-modal" id="add-feature-modal" aria-labelledby="add-feature-title">
        <div class="admin-modal-header">
            <div>
                <h2 id="add-feature-title">Add a feature</h2>
                <p>Define something plans can switch on or limit.</p>
            </div>
            <button type="button" class="admin-modal-close" data-modal-close aria-label="Close">{!! $modalClose !!}</button>
        </div>
        <form method="POST" action="{{ route('admin.features.store') }}" class="admin-modal-form">
            @csrf
            <div class="admin-modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="new-feature-name">Name</label>
                        <input class="form-control" id="new-feature-name" name="name" maxlength="160" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="new-feature-code">Code</label>
                        <input class="form-control" id="new-feature-code" name="code" maxlength="100" pattern="[a-z0-9][a-z0-9._-]*" required>
                        <div class="form-text">Lowercase letters, numbers, dots, underscores, hyphens.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="new-feature-category">Category</label>
                        <input class="form-control" id="new-feature-category" name="category" maxlength="80" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="new-feature-entitlement-type">Access type</label>
                        <select class="form-select" id="new-feature-entitlement-type" name="entitlement_type" required>
                            <option value="boolean">On / off</option>
                            <option value="limit">Numeric limit</option>
                        </select>
                        <div class="form-text">Cannot be changed after creation.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="new-feature-description">Description</label>
                        <textarea class="form-control" id="new-feature-description" name="description" maxlength="2000" rows="3"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <span class="form-check-label">Active and available in plan editors</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-modal-close>Cancel</button>
                <button class="btn btn-success px-3" type="submit" data-saving="Adding…">Add feature</button>
            </div>
        </form>
    </dialog>
</div>

<script data-admin-page-script>
(function () {
    var root = document.querySelector('.admin-data-page');
    if (!root) return;
    var KEY = 'admin-plans-open-modal';

    function syncScrollLock() {
        document.documentElement.style.overflow = root.querySelector('dialog[open]') ? 'hidden' : '';
    }

    function openModal(id) {
        var dialog = document.getElementById(id);
        if (!dialog || dialog.open) return dialog;
        dialog.showModal();
        syncScrollLock();
        return dialog;
    }

    root.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-modal-open]');
        if (opener) { openModal(opener.getAttribute('data-modal-open')); return; }

        var closer = event.target.closest('[data-modal-close]');
        if (closer) { closer.closest('dialog').close(); return; }

        // Click on the backdrop (the dialog element itself) closes it
        if (event.target.tagName === 'DIALOG') event.target.close();
    });

    // 'close' does not bubble, so listen in the capture phase
    root.addEventListener('close', syncScrollLock, true);

    // Remember which modal was submitted so it can reopen if validation fails
    root.addEventListener('submit', function (event) {
        event.stopPropagation();
        var dialog = event.target.closest('dialog');
        if (dialog) {
            try { sessionStorage.setItem(KEY, dialog.id); } catch (e) {}
            var btn = event.target.querySelector('[data-saving]');
            if (btn) {
                setTimeout(function () {
                    btn.disabled = true;
                    btn.textContent = btn.getAttribute('data-saving');
                }, 0);
            }
        }
    });

    // Limit rows: only show the number box when "Set maximum" is chosen
    function syncLimit(select) {
        var input = select.parentElement.querySelector('[data-limit-input]');
        if (input) input.hidden = select.value !== 'limited';
    }
    root.querySelectorAll('[data-limit-mode]').forEach(syncLimit);
    root.addEventListener('change', function (event) {
        if (event.target.matches('[data-limit-mode]')) syncLimit(event.target);
    });

    // Filter features inside the plan editor
    root.addEventListener('input', function (event) {
        var box = event.target.closest('[data-filter-rows]');
        if (box) {
            var editor = box.closest('.admin-form-section').querySelector('.admin-entitlement-editor');
            var q = box.value.trim().toLowerCase();
            var shown = 0;
            editor.querySelectorAll('.admin-entitlement-row').forEach(function (row) {
                var ok = !q || row.getAttribute('data-name').indexOf(q) !== -1;
                row.hidden = !ok;
                if (ok) shown++;
            });
            var empty = editor.querySelector('[data-filter-empty]');
            if (empty) empty.hidden = shown !== 0;
        }

        if (event.target.id === 'feature-table-search') {
            var term = event.target.value.trim().toLowerCase();
            var rows = Array.prototype.slice.call(root.querySelectorAll('#feature-table-body tr[data-search]'));
            var count = 0;
            rows.forEach(function (row) {
                var ok = !term || row.getAttribute('data-search').indexOf(term) !== -1;
                row.hidden = !ok;
                if (ok) count++;
            });
            var none = root.querySelector('#feature-table-empty');
            if (none) none.hidden = count !== 0;
            var label = root.querySelector('#feature-table-count');
            if (label) label.textContent = count === rows.length ? rows.length + (rows.length === 1 ? ' feature' : ' features') : count + ' of ' + rows.length;
        }
    });

    // Reopen the submitted modal when the server returned validation errors
    if (root.getAttribute('data-has-errors') === '1') {
        var id = null;
        try { id = sessionStorage.getItem(KEY); } catch (e) {}
        var dialog = id && openModal(id);
        var alertBox = root.querySelector('.admin-errors');
        if (dialog && alertBox) {
            var body = dialog.querySelector('.admin-modal-body');
            if (body) body.insertBefore(alertBox.cloneNode(true), body.firstChild);
        }
    }
    try { sessionStorage.removeItem(KEY); } catch (e) {}
})();
</script>
@endsection