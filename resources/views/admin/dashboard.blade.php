@extends('layouts.admin')

@section('title', 'Admin dashboard')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
<style>
    .admin-dashboard {
        color: #243024;
    }

    .dashboard-muted {
        color: #717a71;
    }

    .dashboard-page-heading h1 {
        font-size: 1.65rem;
        font-weight: 650;
        letter-spacing: -0.035em;
    }

    .dashboard-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin-bottom: 1rem;
        border: 1px solid #e1e5df;
        border-radius: 0.45rem;
        background: #fff;
    }
.dashboard-section-heading a {
    background: #d0f2c8;
    padding: 2px 10px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 500;
}
    .dashboard-kpi {
        min-width: 0;
        padding: 1rem 1.2rem;
    }

    .dashboard-kpi + .dashboard-kpi {
        border-left: 1px solid #e8ebe6;
    }

    .dashboard-kpi-label {
           color: #40ad25;
    font-size: 14px;
    font-weight: 500;
    }

    .dashboard-kpi-value {
        margin-top: 0.35rem;
        font-size: 1.75rem;
        font-weight: 600;
        letter-spacing: -0.045em;
        line-height: 1.15;
    }

    .dashboard-section {
        border: 1px solid #e1e5df;
        border-radius: 0.45rem;
        background: #fff;
    }

    .dashboard-section-heading {
        padding: 1rem 1.1rem;
        border-bottom: 1px solid #e8ebe6;
    }

    .dashboard-section-heading h2 {
        margin: 0;
        font-size: 0.97rem;
        font-weight: 600;
    }

    .dashboard-table {
        min-width: 35rem;
    }

    .dashboard-table th {
        background: #f8f9f7;
        color: #697369;
        font-size: 0.7rem;
        font-weight: 600;
        letter-spacing: 0.045em;
        text-transform: uppercase;
    }

    .dashboard-table td,
    .dashboard-table th {
        padding: 0.8rem 1rem;
        vertical-align: middle;
    }

    .dashboard-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .dashboard-summary-row + .dashboard-summary-row {
        border-top: 1px solid #edf0ec;
    }

    .dashboard-summary-row {
        padding: 0.8rem 0;
    }

    .dashboard-summary-row:first-child {
        padding-top: 0;
    }

    .dashboard-summary-row:last-child {
        padding-bottom: 0;
    }

    @media (max-width: 767.98px) {
        .dashboard-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .dashboard-kpi:nth-child(3) {
            border-left: 0;
            border-top: 1px solid #e8ebe6;
        }

        .dashboard-kpi:nth-child(4) {
            border-top: 1px solid #e8ebe6;
        }
    }
</style>
@endsection

@section('body')
<div class="admin-dashboard">
    <main class="container-fluid px-3 px-lg-4 py-4">
        <div class="dashboard-page-heading d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="mb-1">Overview</h1>
                <p class="dashboard-muted mb-0">Platform activity and account totals</p>
            </div>
            <a href="{{ route('admin.restaurants.create') }}" data-ajax-page class="btn btn-success">Create restaurant</a>
        </div>

        <section class="dashboard-kpis" aria-label="Platform totals">
            <div class="dashboard-kpi">
                <div class="dashboard-kpi-label">Restaurants</div>
                <div class="dashboard-kpi-value">{{ number_format($stats['restaurants']) }}</div>
            </div>
            <div class="dashboard-kpi">
                <div class="dashboard-kpi-label">Active restaurants</div>
                <div class="dashboard-kpi-value">{{ number_format($stats['active_restaurants']) }}</div>
            </div>
            <div class="dashboard-kpi">
                <div class="dashboard-kpi-label">Linked users</div>
                <div class="dashboard-kpi-value">{{ number_format($stats['linked_users']) }}</div>
            </div>
            <div class="dashboard-kpi">
                <div class="dashboard-kpi-label">Active subscriptions</div>
                <div class="dashboard-kpi-value">{{ number_format($stats['active_subscriptions']) }}</div>
                <div class="small dashboard-muted mt-1">{{ number_format($stats['total_subscriptions']) }} assignments total</div>
            </div>
        </section>

        <div class="row g-4">
            <div class="col-12 col-xl-7">
                <section class="dashboard-section" aria-labelledby="recent-restaurants-heading">
                    <div class="dashboard-section-heading d-flex align-items-center justify-content-between gap-3">
                        <h2 id="recent-restaurants-heading">Recently added restaurants</h2>
                        <a href="{{ route('admin.restaurants.index') }}" data-ajax-page class="small text-success text-decoration-none">View all</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 dashboard-table">
                            <thead>
                                <tr>
                                    <th scope="col">Restaurant</th>
                                    <th scope="col">Accounts</th>
                                    <th scope="col">Created</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recent_restaurants as $restaurant)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $restaurant->name }}</div>
                                            <div class="small dashboard-muted font-monospace">{{ $restaurant->id }}</div>
                                        </td>
                                        <td>{{ number_format($restaurant->users_count) }}</td>
                                        <td>{{ $restaurant->created_at?->format('M j, Y') }}</td>
                                        <td>
                                            @if ($restaurant->is_active)
                                                <span class="text-success">Active</span>
                                            @else
                                                <span class="dashboard-muted">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="p-4 text-center dashboard-muted">No restaurants have been created.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-5">
                <section class="dashboard-section mb-4" aria-labelledby="plan-breakdown-heading">
                    <div class="dashboard-section-heading d-flex align-items-center justify-content-between gap-3">
                        <h2 id="plan-breakdown-heading">Subscriptions by plan</h2>
                        <a href="{{ route('admin.subscriptions.index') }}" data-ajax-page class="small text-success text-decoration-none">Details</a>
                    </div>
                    <div class="p-3">
                        @forelse ($plan_breakdown as $plan)
                            <div class="dashboard-summary-row d-flex align-items-center justify-content-between gap-3">
                                <span>{{ $plan->name }}</span>
                                <span class="fw-semibold">{{ number_format($plan->subscriptions_count) }}</span>
                            </div>
                        @empty
                            <p class="small dashboard-muted mb-0">No subscription records.</p>
                        @endforelse
                    </div>
                </section>

                <section class="dashboard-section" aria-labelledby="recent-subscriptions-heading">
                    <div class="dashboard-section-heading d-flex align-items-center justify-content-between gap-3">
                        <h2 id="recent-subscriptions-heading">Recent assignments</h2>
                        <a href="{{ route('admin.subscriptions.index') }}" data-ajax-page class="small text-success text-decoration-none">View all</a>
                    </div>
                    <div class="p-3">
                        @forelse ($recent_subscriptions as $subscription)
                            <div class="dashboard-summary-row d-flex align-items-start justify-content-between gap-3">
                                <div>
                                    <div class="fw-semibold">{{ $subscription->restaurant_name }}</div>
                                    <div class="small dashboard-muted">{{ $subscription->plan_name_snapshot }} 路 {{ ucfirst($subscription->billing_cycle_snapshot) }}</div>
                                </div>
                                <span class="small text-capitalize">{{ $subscription->display_status }}</span>
                            </div>
                        @empty
                            <p class="small dashboard-muted mb-0">No subscription records.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </main>
</div>
@endsection
