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

.dashboard-section-heading a {
    background: #d0f2c8;
    padding: 2px 10px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 500;
}
  
.dashboard-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 1.2rem;
}

.dashboard-kpi {
    min-width: 0;
    position: relative;
    padding: 20px 22px;
    background: #fff;
    border: 1px solid #e7ece4;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgb(30 60 20 / 3%);
    transition: all .25s ease;
    overflow: hidden;
}


.dashboard-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.dashboard-kpi-label {
       color: #363636;
    font-size: 16px;
    font-weight: 600;
}

.dashboard-kpi-icon {
    width: 43px;
    height: 43px;
    min-width: 43px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #edf8e9;
    border-radius: 11px;
    color: #278a0e;
}

.dashboard-kpi-icon svg {
    width: 22px;
    height: 22px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.dashboard-kpi-value {
    color: #1d2b1d;
    font-size: 30px;
    font-weight: 700;
    letter-spacing: -1px;
    line-height: 1.2;
}

.dashboard-kpi-footer {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-top: 9px;
    color: #929c8e;
    font-size: 11px;
    font-weight: 500;
}

.dashboard-status-dot {
    width: 7px;
    height: 7px;
    background: #35b52b;
    border-radius: 50%;
    box-shadow: 0 0 0 3px #e9f8e5;
}


.dashboard-section-heading a {
    background: #eaf7e6;
    color: #278a0e;
    padding: 5px 12px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: all .2s ease;
}


/* Restaurants - Green */
.dashboard-kpi:nth-child(1) .dashboard-kpi-icon {
    background: #e8f7e5;
    color: #278a0e;
}

/* Active Restaurants - Blue */
.dashboard-kpi:nth-child(2) .dashboard-kpi-icon {
    background: #e7f1ff;
    color: #2878d0;
}

/* Linked Users - Purple */
.dashboard-kpi:nth-child(3) .dashboard-kpi-icon {
    background: #f1eaff;
    color: #8154cc;
}

/* Active Subscriptions - Orange */
.dashboard-kpi:nth-child(4) .dashboard-kpi-icon {
    background: #fff1e3;
    color: #e58a27;
}
@media (max-width: 991px) {
    .dashboard-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {
    .dashboard-kpis {
        gap: 10px;
    }

    .dashboard-kpi {
        padding: 15px;
    }

    .dashboard-kpi-value {
        font-size: 25px;
    }

    .dashboard-kpi-icon {
        width: 36px;
        height: 36px;
        min-width: 36px;
    }

    .dashboard-kpi-icon svg {
        width: 19px;
        height: 19px;
    }

    .dashboard-kpi-label {
        font-size: 12px;
    }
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

.dashboard-section-heading a:hover {
    background: #278a0e;
    color: #fff !important;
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

   table tbody tr td span.text-success, table tbody tr td {
    font-size: 14px;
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
            <a href="{{ route('admin.restaurants.create') }}" data-ajax-page class="btn btn-success px-3 py-2">
                <span class="admin-nav-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"></path></svg>
            </span>
            Create restaurant
            </a>
        </div>

        
<section class="dashboard-kpis" aria-label="Platform totals">

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-top">
            <div class="dashboard-kpi-label">Restaurants</div>
            <span class="dashboard-kpi-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01M9 12h.01M15 12h.01"/>
                </svg>
            </span>
        </div>
        <div class="dashboard-kpi-value">{{ number_format($stats['restaurants']) }}</div>
        <div class="dashboard-kpi-footer">Total registered restaurants</div>
    </div>

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-top">
            <div class="dashboard-kpi-label">Active restaurants</div>
            <span class="dashboard-kpi-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M3 10h18M5 10v10h14V10M4 10l2-6h12l2 6M9 20v-6h6v6"/>
                    <path d="m9 7 2 2 4-4"/>
                </svg>
            </span>
        </div>
        <div class="dashboard-kpi-value">{{ number_format($stats['active_restaurants']) }}</div>
        <div class="dashboard-kpi-footer">
            <span class="dashboard-status-dot"></span>
            Currently active
        </div>
    </div>

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-top">
            <div class="dashboard-kpi-label">Linked users</div>
            <span class="dashboard-kpi-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </span>
        </div>
        <div class="dashboard-kpi-value">{{ number_format($stats['linked_users']) }}</div>
        <div class="dashboard-kpi-footer">Connected platform users</div>
    </div>

    <div class="dashboard-kpi">
        <div class="dashboard-kpi-top">
            <div class="dashboard-kpi-label">Active subscriptions</div>
            <span class="dashboard-kpi-icon">
                <svg viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="15" rx="2"/>
                    <path d="M3 10h18M7 15h4M7 2v6M17 2v6"/>
                    <path d="m15 15 1.5 1.5L20 13"/>
                </svg>
            </span>
        </div>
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
                                    <div class="small dashboard-muted">{{ $subscription->plan_name_snapshot }} | {{ ucfirst($subscription->billing_cycle_snapshot) }}</div>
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
