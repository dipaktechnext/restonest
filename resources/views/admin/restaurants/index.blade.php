@extends('layouts.admin')

@section('title', 'Restaurants')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<style>
    :root {
        --restonest-green: #238a16;
        --restonest-green-dark: #176d13;
        --restonest-ink: #1d2b1d;
        --restonest-muted: #5f6b5f;
        --restonest-line: #dfe5d8;
        --restonest-bg: #f6f7f3;
    }

    .restaurants-page {
        background: var(--restonest-bg);
        color: var(--restonest-ink);
    }

    .restaurants-muted {
        color: var(--restonest-muted);
    }

    .restaurants-panel {
        background: #fff;
        border: 1px solid var(--restonest-line);
        border-radius: 0.8rem;
        box-shadow: 0 0.5rem 1.5rem rgb(29 43 29 / 5%);
        overflow: hidden;
    }

    .restaurants-panel .form-control {
        border-color: #cfd8c7;
        min-height: 2.75rem;
    }

    .restaurants-panel .form-control:focus {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 0.2rem rgb(35 138 22 / 16%);
    }

    .btn-restonest {
        background: var(--restonest-green);
        border-color: var(--restonest-green);
        color: #fff;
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

    .restaurant-row + .restaurant-row {
        border-top: 1px solid var(--restonest-line);
    }

    .restaurant-id {
        display: block;
        margin-top: 0.3rem;
        font-size: 0.72rem;
        line-height: 1.35;
        color: var(--restonest-muted);
        overflow-wrap: anywhere;
    }

    .restaurant-page-heading {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
    }

    .restaurant-eyebrow {
        color: var(--restonest-green-dark);
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
    }

    .restaurant-count {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.55rem 0.8rem;
        border: 1px solid #d5e7d0;
        border-radius: 999px;
        background: #edf6e9;
        color: var(--restonest-green-dark);
        font-size: 0.9rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .restaurant-count strong {
        font-size: 1.05rem;
    }

    .restaurant-table {
        min-width: 1080px;
        table-layout: fixed;
    }

    .restaurant-table thead th {
        padding: 0.9rem 1rem;
        border-bottom: 1px solid #dce8d8;
        background: #edf5eb;
        color: #365336;
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.055em;
        text-transform: uppercase;
    }

    .restaurant-table tbody td {
        padding: 1rem;
        border-color: #edf0e9;
        vertical-align: middle;
    }

    .restaurant-table tbody tr:hover > * {
        background: #f7fbf5;
    }

    .restaurant-database {
        display: inline-block;
        max-width: 100%;
        padding: 0.35rem 0.5rem;
        border-radius: 0.35rem;
        background: #edf6e9;
        color: var(--restonest-green-dark);
        font-size: 0.75rem;
        line-height: 1.45;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    .restaurant-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
    }

    .restaurant-actions .btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        white-space: nowrap;
    }

    .restaurant-action-icon {
        width: 0.95rem;
        height: 0.95rem;
        flex: 0 0 auto;
        fill: none;
        stroke: currentColor;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-width: 1.7;
    }

    .restaurant-status {
        min-width: 4.5rem;
        text-align: center;
    }

    @media (max-width: 575.98px) {
        .restaurant-page-heading {
            align-items: flex-start;
        }

    }

    @media (min-width: 992px) {
        .restaurants-form-col {
            position: sticky;
            top: 1.5rem;
        }
    }
</style>
@endsection

@section('body')
<div class="restaurants-page min-vh-100">
    <main class="container py-4 py-lg-5">
        @if (session('status'))
            <div role="status" class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if (session('warning'))
            <div role="alert" class="alert alert-warning">{{ session('warning') }}</div>
        @endif

        <div class="restaurant-page-heading mb-4">
            <div>
                <div class="restaurant-eyebrow mb-1">Restaurant management</div>
                <h1 class="h3 fw-bold mb-1">Restaurants</h1>
                <p class="restaurants-muted mb-0">Manage restaurant accounts, access, and tenant databases.</p>
            </div>
            <div class="restaurant-count" aria-label="{{ $restaurants->count() }} restaurants">
                <strong>{{ $restaurants->count() }}</strong>
                <span>{{ $restaurants->count() === 1 ? 'restaurant' : 'restaurants' }}</span>
            </div>
        </div>

        <section class="restaurants-panel" aria-labelledby="restaurant-list-heading">
            <div class="px-4 pt-4 pb-3 border-bottom">
                <h2 id="restaurant-list-heading" class="h5 fw-bold mb-1">All restaurants</h2>
                <p class="restaurants-muted small mb-0">Each restaurant has its own database.</p>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 restaurant-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="width: 23%;">Restaurant</th>
                            <th scope="col" style="width: 20%;">Users</th>
                            <th scope="col" style="width: 27%;">Database</th>
                            <th scope="col" style="width: 17%;">Subscription</th>
                            <th scope="col" style="width: 10%;">Status</th>
                            <th scope="col" style="width: 13%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($restaurants as $restaurant)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $restaurant->name }}</div>
                                    <span class="font-monospace restaurant-id">{{ $restaurant->id }}</span>
                                </td>
                                <td>
                                    @forelse ($restaurant->users as $linkedUser)
                                        <div class="mb-2">
                                            <div class="fw-semibold">
                                                {{ $linkedUser->name }}
                                                @if ($linkedUser->is_master_admin)
                                                    <span class="badge text-bg-secondary">Platform admin</span>
                                                @endif
                                            </div>
                                            <div class="small restaurants-muted text-break mt-1">{{ $linkedUser->email }}</div>
                                            <div class="small restaurants-muted mt-1">
                                                @if ($linkedUser->email_verified_at)
                                                    Verified account
                                                @else
                                                    Email not verified
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <span class="restaurants-muted">No owner assigned</span>
                                    @endforelse
                                </td>
                                <td>
                                    @if ($restaurant->tenancy_db_name)
                                        <code class="restaurant-database">{{ $restaurant->tenancy_db_name }}</code>
                                    @else
                                        <span class="restaurants-muted">Not set</span>
                                    @endif
                                </td>
                                <td>
                                    @php($subscription = $subscriptionSummaries->get($restaurant->id))
                                    @if ($subscription)
                                        <div class="fw-semibold">{{ $subscription->plan_name_snapshot }}</div>
                                        <div class="small restaurants-muted text-capitalize">
                                            {{ $subscription->billing_cycle_snapshot }} · {{ $subscription->status }}
                                        </div>
                                    @else
                                        <span class="restaurants-muted">Not assigned</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($restaurant->is_active)
                                        <span class="badge text-bg-success restaurant-status">Active</span>
                                    @else
                                        <span class="badge text-bg-secondary restaurant-status">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="restaurant-actions">
                                        @if ($restaurant->users->isNotEmpty())
                                            <a href="{{ route('admin.restaurants.edit', $restaurant) }}" data-ajax-page class="btn btn-sm btn-outline-primary" aria-label="Edit {{ $restaurant->name }}" title="Edit restaurant">
                                                <svg class="restaurant-action-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
                                                <span>Edit</span>
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.restaurants.status', $restaurant) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $restaurant->is_active ? '0' : '1' }}">
                                            @if ($restaurant->is_active)
                                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Deactivate {{ $restaurant->name }}" title="Deactivate restaurant">
                                                    <svg class="restaurant-action-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M8 12h8"></path></svg>
                                                    <span>Deactivate</span>
                                                </button>
                                            @else
                                                <button type="submit" class="btn btn-sm btn-outline-success" aria-label="Activate {{ $restaurant->name }}" title="Activate restaurant">
                                                    <svg class="restaurant-action-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path></svg>
                                                    <span>Activate</span>
                                                </button>
                                            @endif
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center">
                                    <h3 class="h6 fw-bold">No restaurants yet</h3>
                                    <p class="restaurants-muted mb-0">Create a restaurant to get started.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
@endsection