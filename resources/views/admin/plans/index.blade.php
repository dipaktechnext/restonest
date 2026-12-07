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
        color: #243024;
    }

    .admin-data-muted {
        color: var(--admin-muted);
    }

    .admin-data-panel,
    .admin-plan-section {
        border: 1px solid var(--admin-border);
        border-radius: 0.85rem;
        background: #fff;
        box-shadow: 0 0.25rem 1rem rgb(28 54 28 / 4%);
    }

    .admin-page-heading {
        padding: 1.35rem 1.5rem;
        border: 1px solid var(--admin-border);
        border-radius: 1rem;
        background: linear-gradient(120deg, #fff 30%, #f0f7ee);
    }

    .admin-page-eyebrow,
    .admin-section-eyebrow {
        margin-bottom: 0.35rem;
        color: var(--admin-green);
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
    }

    .admin-page-heading h1 {
        letter-spacing: -0.035em;
    }

    .admin-page-counts {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .admin-count-chip,
    .admin-state-chip,
    .admin-type-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.65rem;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 650;
        line-height: 1.2;
        white-space: nowrap;
    }

    .admin-count-chip {
        border-color: var(--admin-border);
        background: #fff;
        color: #566156;
    }

    .admin-state-chip-active {
        border-color: #cde8c8;
        background: #edf8eb;
        color: #216a19;
    }

    .admin-state-chip-inactive {
        border-color: #e3e7e1;
        background: #f6f7f5;
        color: #596259;
    }

    .admin-state-chip-current {
        border-color: #cde8c8;
        background: #edf8eb;
        color: #216a19;
    }

    .admin-type-chip-limit {
        border-color: #d3e2f5;
        background: #f0f6ff;
        color: #315f96;
    }

    .admin-type-chip-boolean {
        border-color: #e3e7e1;
        background: #f6f7f5;
        color: #596259;
    }

    .admin-section-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .admin-plan-section {
        overflow: hidden;
    }

    .admin-plan-heading,
    .admin-data-panel-heading {
        padding: 1.05rem 1.25rem;
        border-bottom: 1px solid #e8eee6;
    }

    .admin-plan-heading {
        background: linear-gradient(110deg, #fff, #fbfdf9);
    }

    .admin-plan-heading h2 {
        letter-spacing: -0.02em;
    }

    .admin-plan-version + .admin-plan-version {
        border-top: 1px solid #e8eee6;
    }

    .admin-plan-version-title {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
        padding: 0.95rem 1.25rem 0.55rem;
        color: #566156;
        font-size: 0.75rem;
        font-weight: 650;
    }

    .admin-plan-table {
        min-width: 46rem;
    }

    .admin-plan-table th {
        background: #f7f9f6;
        color: #697369;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .admin-plan-table th,
    .admin-plan-table td {
        padding: 0.75rem 0.9rem;
        vertical-align: top;
    }

    .admin-plan-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .admin-plan-table tbody tr:hover {
        background: #fbfdf9;
    }

    .admin-summary-details summary,
    .admin-edit-summary,
    .admin-feature-edit-summary {
        color: var(--admin-green);
        cursor: pointer;
        font-weight: 650;
        list-style: none;
    }

    .admin-summary-details summary::-webkit-details-marker,
    .admin-edit-summary::-webkit-details-marker,
    .admin-feature-edit-summary::-webkit-details-marker {
        display: none;
    }

    .admin-summary-details summary::after,
    .admin-edit-summary::after,
    .admin-feature-edit-summary::after {
        display: inline-block;
        margin-left: 0.4rem;
        content: "+";
        font-size: 1rem;
        line-height: 0.8;
    }

    .admin-summary-details[open] summary::after,
    .admin-edit[open] .admin-edit-summary::after,
    .admin-feature-edit[open] .admin-feature-edit-summary::after {
        content: "−";
    }

    .admin-plan-entitlement-detail {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 0.3rem 0.5rem;
        padding: 0.45rem 0;
        border-bottom: 1px solid #edf0ec;
    }

    .admin-plan-entitlement-detail:last-child {
        border-bottom: 0;
    }

    .admin-plan-entitlement-value {
        color: #566156;
    }

    .admin-plan-editor {
        padding: 1.25rem;
        border-top: 1px solid #e8eee6;
        background: var(--admin-background);
    }

    .admin-plan-editor-intro {
        padding: 0.85rem 1rem;
        border: 1px solid #dfeadd;
        border-radius: 0.65rem;
        background: #f2f8f0;
        color: #526052;
        font-size: 0.78rem;
    }

    .admin-entitlement-list {
        columns: 2;
        column-gap: 2rem;
        margin: 0.75rem 0 0;
        padding-left: 1rem;
    }

    .admin-entitlement-list li {
        break-inside: avoid;
        margin-bottom: 0.4rem;
        font-size: 0.78rem;
    }

    .admin-entitlement-list code {
        color: var(--admin-muted);
        font-size: 0.68rem;
    }

    .admin-feature-catalog {
        min-width: 48rem;
    }

    .admin-feature-catalog th {
        color: #697369;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .admin-feature-catalog td,
    .admin-feature-catalog th {
        padding: 0.85rem 0.9rem;
        vertical-align: middle;
    }

    .admin-feature-form {
        background: #fbfdf9;
    }

    .admin-feature-description {
        max-width: 38rem;
        color: var(--admin-muted);
        font-size: 0.78rem;
    }

    .admin-feature-edit {
        min-width: 15rem;
        max-width: 24rem;
        padding: 0.65rem 0.75rem;
        border: 1px solid var(--admin-border);
        border-radius: 0.6rem;
        background: #fff;
    }

    .admin-empty-state {
        padding: 2rem 1.25rem;
        color: var(--admin-muted);
        text-align: center;
    }

    .admin-empty-state-title {
        margin-bottom: 0.25rem;
        color: var(--admin-ink);
        font-weight: 650;
    }

    .admin-entitlement-editor {
        max-height: 32rem;
        overflow: auto;
        border: 1px solid var(--admin-border);
        border-radius: 0.7rem;
        background: #fff;
    }

    .admin-entitlement-editor-heading {
        position: sticky;
        z-index: 1;
        top: 0;
        border-bottom: 1px solid var(--admin-border);
        background: #f7f9f6;
    }

    .admin-entitlement-row + .admin-entitlement-row {
        border-top: 1px solid #edf0ec;
    }

    .admin-entitlement-row:hover {
        background: #fbfdf9;
    }

    .admin-entitlement-feature-code {
        display: block;
        margin-top: 0.15rem;
        color: var(--admin-muted);
        font-size: 0.68rem;
        overflow-wrap: anywhere;
    }

    .admin-entitlement-cycle-label {
        display: none;
        margin-bottom: 0.3rem;
        color: var(--admin-muted);
        font-size: 0.64rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .admin-data-page .btn:focus-visible,
    .admin-data-page summary:focus-visible {
        outline: 3px solid rgb(38 117 29 / 25%);
        outline-offset: 2px;
    }

    @media (max-width: 767.98px) {
        .admin-entitlement-editor-heading {
            display: none !important;
        }

        .admin-entitlement-row {
            padding-top: 0.85rem !important;
            padding-bottom: 0.85rem !important;
        }

        .admin-entitlement-cycle-label {
            display: block;
        }
    }

    @media (max-width: 575.98px) {
        .admin-page-heading {
            padding: 1.1rem;
        }

        .admin-plan-editor {
            padding: 0.9rem;
        }

        .admin-entitlement-list {
            columns: 1;
        }
    }
</style>
@endsection

@section('body')
<div class="admin-data-page">
    <main class="container-fluid px-3 px-md-4 py-4 py-lg-5">
        <div class="admin-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <div class="admin-page-eyebrow">Platform billing</div>
                <h1 class="h3 fw-semibold mb-1">Plans &amp; features</h1>
                <p class="admin-data-muted mb-0">Set pricing, compare access, and manage the feature catalog.</p>
            </div>
            <div class="admin-page-counts" aria-label="Catalog totals">
                <span class="admin-count-chip">{{ number_format($plans->count()) }} {{ \Illuminate\Support\Str::plural('plan', $plans->count()) }}</span>
                <span class="admin-count-chip">{{ number_format($features->count()) }} {{ \Illuminate\Support\Str::plural('feature', $features->count()) }}</span>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <div class="fw-semibold">Please review the subscription catalog details.</div>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="admin-data-panel mb-4" aria-labelledby="create-plan-heading">
            <div class="admin-data-panel-heading">
                <div class="admin-section-eyebrow">Step 1 · Pricing</div>
                <h2 id="create-plan-heading" class="h5 fw-bold mb-1">Create a plan</h2>
                <p class="small admin-data-muted mb-0">Enter a name, unique code, and at least one billing price. You can set plan access in the editor below.</p>
            </div>
            <form method="POST" action="{{ route('admin.plans.store') }}" class="p-3 p-lg-4">
                @csrf
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="new-plan-name">Plan name</label>
                        <input class="form-control" id="new-plan-name" name="name" maxlength="120" required value="{{ old('name') }}">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="new-plan-code">Plan code</label>
                        <input class="form-control" id="new-plan-code" name="code" maxlength="60" pattern="[a-z0-9][a-z0-9_-]*" required value="{{ old('code') }}">
                        <div class="form-text">Lowercase letters, numbers, underscores, and hyphens.</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="new-plan-order">Display order</label>
                        <input class="form-control" id="new-plan-order" type="number" name="display_order" min="0" max="65535" required value="{{ old('display_order', 0) }}">
                    </div>
                    <div class="col-12">
                        <div class="row g-3">
                            @foreach (['monthly' => 'Monthly', 'yearly' => 'Yearly'] as $cycle => $label)
                                <div class="col-12 col-lg-6">
                                    <fieldset class="border rounded p-3">
                                        <legend class="float-none w-auto px-1 fs-6 fw-semibold">{{ $label }} price</legend>
                                        <p class="form-text mt-0">Leave blank if this billing option is not offered.</p>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <label class="form-label" for="new-{{ $cycle }}-amount">Amount</label>
                                                <input class="form-control" id="new-{{ $cycle }}-amount" type="number" name="prices[{{ $cycle }}][amount]" min="0" max="42949672.95" step="0.01" value="{{ old("prices.{$cycle}.amount") }}">
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="new-{{ $cycle }}-currency">Currency</label>
                                                <input class="form-control text-uppercase" id="new-{{ $cycle }}-currency" name="prices[{{ $cycle }}][currency]" maxlength="3" value="{{ old("prices.{$cycle}.currency", 'INR') }}">
                                            </div>
                                            <div class="col-3">
                                                <label class="form-label" for="new-{{ $cycle }}-tax">Tax</label>
                                                <select class="form-select" id="new-{{ $cycle }}-tax" name="prices[{{ $cycle }}][tax_mode]">
                                                    <option value="exclusive" selected>Exclusive</option>
                                                    <option value="inclusive">Inclusive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-3">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <span class="form-check-label">Active</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_selectable" value="1" checked>
                            <span class="form-check-label">Available for selection</span>
                        </label>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-success px-3" type="submit">Create plan <span class="ms-1" aria-hidden="true">&rarr;</span></button>
                    </div>
                </div>
            </form>
        </section>

        <section class="mb-4" aria-label="Subscription plans">
            <div class="admin-section-heading">
                <div>
                    <div class="admin-section-eyebrow">Step 2 · Plan access</div>
                    <h2 class="h5 fw-semibold mb-1">Plan catalog</h2>
                    <p class="small admin-data-muted mb-0">Open a plan to review its versions. Edits create a new version and leave existing subscriptions unchanged.</p>
                </div>
                <span class="admin-count-chip">{{ number_format($plans->count()) }} configured</span>
            </div>
            <div class="d-grid gap-3">
                @forelse ($plans as $plan)
                    <section class="admin-plan-section" aria-labelledby="plan-{{ $plan->id }}-heading">
                    <div class="admin-plan-heading d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap align-items-baseline gap-2">
                            <h2 id="plan-{{ $plan->id }}-heading" class="h5 fw-semibold mb-0">{{ $plan->name }}</h2>
                            <code class="small">{{ $plan->code }}</code>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($plan->is_active)
                                <span class="admin-state-chip admin-state-chip-active">Active</span>
                            @else
                                <span class="admin-state-chip admin-state-chip-inactive">Inactive</span>
                            @endif
                            <span class="admin-state-chip {{ $plan->is_selectable ? 'admin-state-chip-active' : 'admin-state-chip-inactive' }}">
                                {{ $plan->is_selectable ? 'Available to assign' : 'Not available to assign' }}
                            </span>
                        </div>
                    </div>

                    @forelse ($plan->versions as $version)
                        <div class="admin-plan-version">
                            <div class="admin-plan-version-title">
                                <span>Version {{ $version->version }}</span>
                                @if ($version->is_current)
                                    <span class="admin-state-chip admin-state-chip-current">Current version</span>
                                @endif
                                @if (! $version->is_active)
                                    <span class="admin-state-chip admin-state-chip-inactive">Inactive version</span>
                                @endif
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
                                        @forelse ($version->prices as $price)
                                            <tr>
                                                <td class="text-capitalize">{{ $price->billing_cycle }}</td>
                                                <td class="fw-semibold">{{ $price->currency }} {{ number_format($price->amount_paise / 100, 2) }}</td>
                                                <td class="text-capitalize">{{ $price->tax_mode }}</td>
                                                <td>
                                                    @if ($version->is_active && $plan->is_active && $price->is_active)
                                                        <span class="text-success">Available</span>
                                                    @else
                                                        <span class="admin-data-muted">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <details class="admin-summary-details">
                                                        <summary class="small">
                                                            {{ $price->enabled_features_count }} enabled
                                                            <span class="admin-data-muted fw-normal">· {{ $price->entitlements->count() }} features</span>
                                                        </summary>
                                                        @forelse ($price->entitlements as $entitlement)
                                                            <div class="admin-plan-entitlement-detail small">
                                                                <span class="fw-medium">{{ $entitlement->name }}</span>
                                                                <span class="admin-plan-entitlement-value">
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
                                                                </span>
                                                                <code>{{ $entitlement->code }}</code>
                                                            </div>
                                                        @empty
                                                            <div class="small admin-data-muted mt-2">No entitlements recorded.</div>
                                                        @endforelse
                                                    </details>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="admin-data-muted">No prices configured for this version.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <p class="admin-data-muted p-3 mb-0">No versions configured.</p>
                    @endforelse

                    @php
                        $currentMonthly = $plan->current_version?->prices->firstWhere('billing_cycle', 'monthly');
                        $currentYearly = $plan->current_version?->prices->firstWhere('billing_cycle', 'yearly');
                    @endphp
                    <details class="admin-edit border-top">
                        <summary class="admin-edit-summary p-3">Edit pricing &amp; plan access</summary>
                        <form method="POST" action="{{ route('admin.plans.update', $plan->id) }}" class="admin-plan-editor">
                            @csrf
                            @method('PUT')
                            <div class="admin-plan-editor-intro mb-3">
                                Saving creates a new plan version. Existing restaurant subscriptions keep their current price and access.
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-5">
                                    <label class="form-label" for="plan-{{ $plan->id }}-name">Plan name</label>
                                    <input class="form-control" id="plan-{{ $plan->id }}-name" name="name" maxlength="120" required value="{{ $plan->name }}">
                                    <div class="form-text">Code: <code>{{ $plan->code }}</code> (immutable)</div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label" for="plan-{{ $plan->id }}-order">Display order</label>
                                    <input class="form-control" id="plan-{{ $plan->id }}-order" type="number" name="display_order" min="0" max="65535" required value="{{ $plan->display_order }}">
                                </div>
                                <div class="col-12 col-md-5 d-flex align-items-end gap-3">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($plan->is_active)>
                                        <span class="form-check-label">Active</span>
                                    </label>
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_selectable" value="1" @checked($plan->is_selectable)>
                                        <span class="form-check-label">Selectable</span>
                                    </label>
                                </div>
                                @foreach (['monthly' => ['Monthly', $currentMonthly], 'yearly' => ['Yearly', $currentYearly]] as $cycle => [$label, $price])
                                    <div class="col-12 col-lg-6">
                                        <fieldset class="border rounded p-3">
                                            <legend class="float-none w-auto px-1 fs-6 fw-semibold">{{ $label }} price</legend>
                                            <p class="form-text mt-0">Leave amount blank to remove this billing option from the new version.</p>
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="form-label" for="plan-{{ $plan->id }}-{{ $cycle }}-amount">Amount</label>
                                                    <input class="form-control" id="plan-{{ $plan->id }}-{{ $cycle }}-amount" type="number" name="prices[{{ $cycle }}][amount]" min="0" max="42949672.95" step="0.01" value="{{ $price ? number_format($price->amount_paise / 100, 2, '.', '') : '' }}">
                                                </div>
                                                <div class="col-3">
                                                    <label class="form-label" for="plan-{{ $plan->id }}-{{ $cycle }}-currency">Currency</label>
                                                    <input class="form-control text-uppercase" id="plan-{{ $plan->id }}-{{ $cycle }}-currency" name="prices[{{ $cycle }}][currency]" maxlength="3" value="{{ $price->currency ?? 'INR' }}">
                                                </div>
                                                <div class="col-3">
                                                    <label class="form-label" for="plan-{{ $plan->id }}-{{ $cycle }}-tax">Tax</label>
                                                    <select class="form-select" id="plan-{{ $plan->id }}-{{ $cycle }}-tax" name="prices[{{ $cycle }}][tax_mode]">
                                                        <option value="exclusive" @selected(($price->tax_mode ?? 'exclusive') === 'exclusive')>Exclusive</option>
                                                        <option value="inclusive" @selected(($price->tax_mode ?? 'exclusive') === 'inclusive')>Inclusive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </fieldset>
                                    </div>
                                @endforeach
                            </div>

                            @if ($activeFeatures->isNotEmpty())
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
                                    <div>
                                        <h3 class="h6 fw-semibold mb-1">Feature access by billing cycle</h3>
                                        <p class="small admin-data-muted mb-0">For limits, choose the base allowance, a maximum total, or unlimited access.</p>
                                    </div>
                                    <span class="small admin-data-muted">Changes apply to new subscriptions</span>
                                </div>
                                <div class="admin-entitlement-editor mb-3">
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
                                        <div class="admin-entitlement-row row g-0 align-items-center px-3 py-2">
                                            <div class="col-6">
                                                <span class="fw-medium">{{ $feature->name }}</span>
                                                <code class="admin-entitlement-feature-code">{{ $feature->code }}</code>
                                            </div>
                                            @foreach ([
                                                'monthly' => $monthlyEntitlement?->value,
                                                'yearly' => $yearlyEntitlement?->value,
                                            ] as $cycle => $value)
                                                <div class="col-12 col-md-3">
                                                    <span class="admin-entitlement-cycle-label">{{ ucfirst($cycle) }}</span>
                                                    @if ($feature->entitlement_type === 'limit')
                                                        <label class="visually-hidden" for="plan-{{ $plan->id }}-{{ $cycle }}-feature-{{ $feature->id }}">Limit for {{ $feature->name }} {{ $cycle }}</label>
                                                        <select class="form-select form-select-sm mb-1" id="plan-{{ $plan->id }}-{{ $cycle }}-feature-{{ $feature->id }}" name="entitlements[{{ $cycle }}][{{ $feature->id }}][mode]">
                                                            <option value="base" @selected($value === false || $value === null)>Base allowance</option>
                                                            <option value="limited" @selected(is_int($value))>Set maximum</option>
                                                            <option value="unlimited" @selected($value === true)>Unlimited</option>
                                                        </select>
                                                        <input class="form-control form-control-sm" type="number" name="entitlements[{{ $cycle }}][{{ $feature->id }}][limit]" min="1" max="65535" value="{{ is_int($value) ? $value : 1 }}" aria-label="Maximum {{ $feature->name }} for {{ $cycle }}">
                                                    @else
                                                        <label class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="entitlements[{{ $cycle }}][{{ $feature->id }}][enabled]" value="1" aria-label="Enable {{ $feature->name }} for {{ $cycle }}" @checked($value === true)>
                                                            <span class="form-check-label small">Enabled</span>
                                                        </label>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            <button class="btn btn-success px-3" type="submit">Save new version</button>
                        </form>
                    </details>
                    </section>
                @empty
                    <div class="admin-data-panel admin-empty-state">
                        <div class="admin-empty-state-title">No plans configured</div>
                        <div>Create a plan above to begin assigning prices and feature access.</div>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="admin-data-panel" aria-labelledby="feature-catalog-heading">
            <div class="admin-data-panel-heading">
                <div class="admin-section-eyebrow">Step 3 · Feature definitions</div>
                <h2 id="feature-catalog-heading" class="h5 fw-bold mb-1">Feature catalog</h2>
                <p class="small admin-data-muted mb-0">Choose whether each feature is on/off or has a numeric limit. A new code still needs a matching application check before it can restrict software access.</p>
            </div>
            <form method="POST" action="{{ route('admin.features.store') }}" class="admin-feature-form p-3 p-lg-4 border-bottom">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-2">
                        <label class="form-label" for="new-feature-code">Code</label>
                        <input class="form-control" id="new-feature-code" name="code" maxlength="100" pattern="[a-z0-9][a-z0-9._-]*" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label" for="new-feature-name">Name</label>
                        <input class="form-control" id="new-feature-name" name="name" maxlength="160" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label" for="new-feature-category">Category</label>
                        <input class="form-control" id="new-feature-category" name="category" maxlength="80" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label" for="new-feature-entitlement-type">Access type</label>
                        <select class="form-select" id="new-feature-entitlement-type" name="entitlement_type" required>
                            <option value="boolean">On / off</option>
                            <option value="limit">Numeric limit</option>
                        </select>
                    </div>
                    <div class="col-12 col-md">
                        <label class="form-label" for="new-feature-description">Description</label>
                        <input class="form-control" id="new-feature-description" name="description" maxlength="2000">
                    </div>
                    <div class="col-12 col-md-auto">
                        <button class="btn btn-success px-3" type="submit">Add feature</button>
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <span class="form-check-label">Active and available in plan editors</span>
                        </label>
                    </div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 admin-feature-catalog">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Feature</th>
                            <th scope="col">Category</th>
                            <th scope="col">Access type</th>
                            <th scope="col">Description &amp; actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($features as $feature)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $feature->name }}</div>
                                    <code class="small">{{ $feature->code }}</code>
                                </td>
                                <td><span class="admin-count-chip">{{ $feature->category }}</span></td>
                                <td>
                                    <span class="admin-type-chip {{ $feature->entitlement_type === 'limit' ? 'admin-type-chip-limit' : 'admin-type-chip-boolean' }}">
                                        {{ $feature->entitlement_type === 'limit' ? 'Numeric limit' : 'On / off' }}
                                    </span>
                                </td>
                                <td>
                                    @if ($feature->is_active)
                                        <span class="admin-state-chip admin-state-chip-active">Active</span>
                                    @else
                                        <span class="admin-state-chip admin-state-chip-inactive">Inactive</span>
                                    @endif
                                    <div class="admin-feature-description mt-2">{{ $feature->description ?: 'No description provided.' }}</div>
                                    <details class="admin-feature-edit mt-2">
                                        <summary class="admin-feature-edit-summary small">Edit details</summary>
                                        <form method="POST" action="{{ route('admin.features.update', $feature->id) }}" class="mt-3">
                                            @csrf
                                            @method('PUT')
                                            <label class="form-label small" for="feature-{{ $feature->id }}-name">Name</label>
                                            <input class="form-control form-control-sm mb-2" id="feature-{{ $feature->id }}-name" name="name" maxlength="160" required value="{{ $feature->name }}">
                                            <label class="form-label small" for="feature-{{ $feature->id }}-category">Category</label>
                                            <input class="form-control form-control-sm mb-2" id="feature-{{ $feature->id }}-category" name="category" maxlength="80" required value="{{ $feature->category }}">
                                            <div class="small admin-data-muted mb-2">
                                                Access type: {{ $feature->entitlement_type === 'limit' ? 'Numeric limit' : 'On / off' }}
                                                <span class="d-block">Access type is fixed after creation.</span>
                                            </div>
                                            <label class="form-label small" for="feature-{{ $feature->id }}-description">Description</label>
                                            <textarea class="form-control form-control-sm mb-2" id="feature-{{ $feature->id }}-description" name="description" maxlength="2000" rows="2">{{ $feature->description }}</textarea>
                                            <label class="form-check small mb-2">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($feature->is_active)>
                                                <span class="form-check-label">Active</span>
                                            </label>
                                            <button class="btn btn-sm btn-outline-success" type="submit">Save feature</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-4 text-center admin-data-muted">No features are configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
@endsection
