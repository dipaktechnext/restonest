@extends('layouts.admin')

@section('title', 'Verify restaurant creation')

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

    .restaurants-panel {
        background: #fff;
        border: 1px solid var(--restonest-line);
        border-radius: 0.5rem;
    }

    .restaurants-muted {
        color: var(--restonest-muted);
    }

    .restaurants-panel .form-control {
        border-color: #cfd8c7;
        min-height: 3rem;
    }

    .restaurants-panel .form-control:focus {
        border-color: var(--restonest-green);
        box-shadow: 0 0 0 0.2rem rgb(35 138 22 / 16%);
    }

    .btn-restonest {
        background: var(--restonest-green);
        border-color: var(--restonest-green);
        color: #fff;
        min-height: 3rem;
    }

    .btn-restonest:hover,
    .btn-restonest:focus-visible {
        background: var(--restonest-green-dark);
        border-color: var(--restonest-green-dark);
        color: #fff;
    }

</style>
@endsection

@section('body')
<div class="restaurants-page min-vh-100">
    <main class="container py-4 py-lg-5">
        <div class="row justify-content-center">
            <section class="col-12 col-md-8 col-lg-6" aria-labelledby="verification-heading">
                <div class="restaurants-panel p-4 p-sm-5">
                    <h1 id="verification-heading" class="h4 fw-bold mb-2">Verify restaurant creation</h1>
                    <p class="restaurants-muted mb-1">An approval code was sent to {{ config('services.platform_owner.email') }}.</p>
                    <p class="restaurants-muted mb-4">Enter the 6-digit code to create <strong>{{ $restaurantName }}</strong>. It expires in {{ $expiresIn }} minutes.</p>

                    @if (session('status'))
                        <div role="status" class="alert alert-success">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.restaurants.verify.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label for="otp" class="form-label fw-semibold">Verification code</label>
                            <input id="otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" required autofocus class="form-control">
                        </div>
                        <button type="submit" class="btn btn-restonest w-100 fw-semibold">Verify and create restaurant</button>
                    </form>

                    <a href="{{ route('admin.restaurants.create') }}" data-ajax-page class="d-inline-block mt-3 small text-decoration-none">Back to restaurant details</a>
                </div>
            </section>
        </div>
    </main>
</div>
@endsection
