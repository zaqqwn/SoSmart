@extends('layouts.guest')

@section('title', 'Log in')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/market-scene.css') }}?v={{ filemtime(public_path('css/market-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@endsection

@section('nav')
    <span class="nav-text">No account?</span>
    <a href="{{ route('register') }}" class="nav-link">Register</a>
@endsection

@section('content')

{{-- The form stands in the pasar malam (partials/market-scene, auth.css). --}}
<div class="auth-scene market-scene" data-scene>

@include('partials.market-scene')

<div class="auth-shell auth-shell-single">

    <section class="auth-card">

        <h1>Log in</h1>
        <p class="page-intro">Welcome back to the campus marketplace.</p>

        @include('partials.flash-messages')

        <form method="POST" action="{{ route('login.store') }}" style="margin-top: 24px;">
            @csrf

            {{-- --- STUDENT ID --- --}}
            <div class="form-group">
                <label for="loginID">Student ID</label>
                <input type="text" id="loginID" name="loginID"
                       class="input-field @error('loginID') input-error @enderror"
                       value="{{ old('loginID') }}" autocomplete="username" autocapitalize="characters"
                       placeholder="2021456789" data-autofocus required>
                <span class="error-msg @error('loginID') show @enderror" id="loginIDError">
                    @error('loginID'){{ $message }}@enderror
                </span>
            </div>

            {{-- --- PASSWORD --- --}}
            @include('partials.password-field', [
                'id'           => 'userPass',
                'label'        => 'Password',
                'autocomplete' => 'current-password',
            ])

            <button type="submit" class="btn btn-primary btn-block">Log in</button>

        </form>

        <!-- <p class="auth-live">{{ $itemCount }} {{ Str::plural('item', $itemCount) }} from {{ $sellerCount }} {{ Str::plural('seller', $sellerCount) }}, open now.</p> -->

    </section>

</div>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}"></script>
    <script src="{{ asset('js/market-scene.js') }}?v={{ filemtime(public_path('js/market-scene.js')) }}"></script>
@endsection
