@extends('layouts.admin')

@section('title', 'Edit restaurant')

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

</style>
@endsection

@section('body')
<div class="restaurants-page min-vh-100">
    <main class="container py-4 py-lg-5">
        <div class="row justify-content-center">
            <section class="col-12 col-lg-8 col-xl-7" aria-labelledby="restaurant-edit-heading">
                <div class="restaurants-panel p-4">
                    <a href="{{ route('admin.restaurants.index') }}" data-ajax-page class="small text-decoration-none">&larr; All restaurants</a>
                    <h1 id="restaurant-edit-heading" class="h4 fw-bold mt-3 mb-1">Edit restaurant</h1>
                    <p class="restaurants-muted small mb-4">Update the restaurant and owner name. The owner email cannot be changed here.</p>

                    @if ($errors->any())
                        <div role="alert" class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.restaurants.update', $restaurant) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Restaurant name</label>
                            <input id="name" name="name" value="{{ old('name', $restaurant->name) }}" required maxlength="150" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="owner_name" class="form-label fw-semibold">Owner name</label>
                            <input id="owner_name" name="owner_name" value="{{ old('owner_name', $owner->name) }}" required maxlength="255" class="form-control">
                        </div>
                        <div class="mb-4">
                            <label for="owner_email" class="form-label fw-semibold">Owner email</label>
                            <input id="owner_email" type="email" value="{{ $owner->email }}" readonly class="form-control">
                        </div>
                        <button type="submit" class="btn btn-restonest w-100 fw-semibold py-2">Save changes</button>
                    </form>
                </div>
            </section>
        </div>
    </main>
</div>
@endsection
