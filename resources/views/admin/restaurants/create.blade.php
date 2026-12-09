@extends('layouts.admin')

@section('title', 'Create restaurant')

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

details.small > summary {
    cursor: pointer;
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

details.small > summary::-webkit-details-marker {
    display: none;
}

details.small > summary::after {
    content: "+";
    font-size: 18px;
    font-weight: 600;
    color: #278a0e;
    margin-left: 10px;
}

details.small[open] > summary::after {
    content: "−";
}
summary.down-det {
    background: #f0f6ee;
    padding: 5px 14px;
    border-left: 2px solid #27841d;
    font-weight: 500;
    color: #27841d;
}

    .restaurants-muted {
        color: var(--restonest-muted);
    }

    .restaurants-panel {
        background: #fff;
        border: 1px solid var(--restonest-line);
        border-radius: 0.5rem;
    }

    .restaurants-panel .form-control {
        border-color: #cfd8c7;
        min-height: 2.75rem;
    }

    .restaurants-panel .form-control:focus {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 0.2rem rgb(35 138 22 / 16%);
    }

    .subscription-option {
        height: 100%;
        border: 1px solid var(--restonest-line);
        border-radius: 12px;
        background: #fff;
    }
ul li {
    color: #555;
}
    .subscription-option:has(input:checked) {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 0.15rem rgb(35 138 22 / 12%);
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
.heading-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.left-btn a {
    background: #d0f2c8;
    padding: 5px 10px;
    border-radius: 25px;
    font-size: 12px;
    font-weight: 500;
    color: #2f801a;
}
</style>
@endsection

@section('body')
<div class="restaurants-page min-vh-100">
    <main class="container py-4 py-lg-5">
        <div class="row justify-content-center">
            <section class="col-12 col-lg-8 col-xl-8" aria-labelledby="restaurant-form-heading">
                <div class="restaurants-panel">
                    <div class="p-4">
                        <div class="heading-top">
                            <div class="left-btn">
                                <a href="{{ route('admin.restaurants.index') }}" data-ajax-page class="small text-decoration-none">&larr; All restaurants</a>
                            </div>
                            <div class="text-end">
                                <h1 id="restaurant-form-heading" class="h4 fw-bold mb-0">Create restaurant</h1>
                                <p class="restaurants-muted small mb-4">This sets up its own database and the owner's login after platform owner approval.</p>
                            </div>
                        </div>
                        @if ($errors->any())
                            <div role="alert" class="alert alert-danger">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.restaurants.store') }}">
                            @csrf
                            <fieldset class="mb-4">
                                <legend class="h6 fw-bold">Choose a subscription plan</legend>
                                <p class="restaurants-muted small">The selected plan activates immediately after OTP approval. No payment is collected here; GST is additional.</p>
                                @if ($planPrices->isEmpty())
                                    <div role="alert" class="alert alert-warning mb-0">No active subscription plans are available. Contact the platform administrator.</div>
                                @else
                                    <div class="row g-2">
                                        @foreach ($planPrices as $price)
                                            <div class="col-12 col-md-6">
                                                <div class="subscription-option p-3">
                                                    <div class="form-check">
                                                        <input
                                                            id="plan-price-{{ $price->id }}"
                                                            name="plan_price_id"
                                                            type="radio"
                                                            value="{{ $price->id }}"
                                                            required
                                                            @checked((string) old('plan_price_id') === (string) $price->id)
                                                            class="form-check-input"
                                                        >
                                                        <label for="plan-price-{{ $price->id }}" class="form-check-label fw-semibold">
                                                            {{ $price->plan_name }} · {{ ucfirst($price->billing_cycle) }}
                                                        </label>
                                                    </div>
                                                    <div class="ms-4 mt-2">
                                                        <div class="fw-bold text-success">
                                                            {{ $price->currency === 'INR' ? '₹' : $price->currency }} {{ number_format($price->amount_paise / 100, 2) }}
                                                            <span class="small fw-normal">/ {{ $price->billing_cycle === 'monthly' ? 'month' : 'year' }}</span>
                                                        </div>
                                                        <details class="small mt-2">
                                                            <summary class="down-det">Included features ({{ count($price->features) }})</summary>
                                                            <ul class="mt-2 mb-0 ps-3">
                                                                @foreach ($price->features as $feature)
                                                                    <li>{{ $feature }}</li>
                                                                @endforeach
                                                            </ul>
                                                        </details>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </fieldset>

                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold">Restaurant name</label>
                                <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" class="form-control">
                            </div>

                            <fieldset class="border-top pt-3 mt-4">
                                <legend class="h6 fw-bold mb-3">Owner account</legend>

                                <div class="mb-3">
                                    <label for="owner_name" class="form-label fw-semibold">Name</label>
                                    <input id="owner_name" name="owner_name" value="{{ old('owner_name') }}" required maxlength="255" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label for="owner_email" class="form-label fw-semibold">Email</label>
                                    <input id="owner_email" name="owner_email" type="email" value="{{ old('owner_email') }}" required maxlength="255" autocomplete="off" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label for="owner_password" class="form-label fw-semibold">Temporary password</label>
                                    <input id="owner_password" name="owner_password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="owner_password_hint" class="form-control">
                                    <div id="owner_password_hint" class="form-text">At least 12 characters.</div>
                                </div>
                                <div class="mb-4">
                                    <label for="owner_password_confirmation" class="form-label fw-semibold">Confirm password</label>
                                    <input id="owner_password_confirmation" name="owner_password_confirmation" type="password" required minlength="12" autocomplete="new-password" class="form-control">
                                </div>
                            </fieldset>

                            <button type="submit" @disabled($planPrices->isEmpty()) class="btn btn-restonest w-100 fw-semibold py-2">Create restaurant</button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>
@endsection
