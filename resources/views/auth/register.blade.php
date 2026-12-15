@extends('layouts.guest')

@section('title', 'Create your account')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/market-scene.css') }}?v={{ filemtime(public_path('css/market-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@endsection

@section('nav')
    <span class="nav-text">Already registered?</span>
    <a href="{{ route('login') }}" class="nav-link">Log in</a>
@endsection

@section('content')

{{-- The form stands in the pasar malam (partials/market-scene, auth.css). --}}
<div class="auth-scene market-scene" data-scene>

@include('partials.market-scene')

<div class="auth-shell auth-shell-single">

    <section class="auth-card">

        <h1>Create your account</h1>
        <p class="page-intro">
            Open to UiTM students. We will email you a six-digit code to confirm the address
            belongs to you.
        </p>

        <form method="POST" action="{{ route('register.store') }}" style="margin-top: 28px;">
            @csrf

            @include('partials.error-summary', ['fields' => ['userName', 'matricNo', 'userEmail', 'userPass', 'userPass_confirmation']])

            {{-- --- FULL NAME --- --}}
            <div class="form-group">
                <label for="userName">Full name</label>
                <input type="text" id="userName" name="userName" class="input-field @error('userName') input-error @enderror"
                       value="{{ old('userName') }}" autocomplete="name" data-autofocus required>
                <span class="error-msg @error('userName') show @enderror" id="userNameError">
                    @error('userName'){{ $message }}@enderror
                </span>
            </div>

            {{-- --- MATRIC NUMBER --- --}}
            <div class="form-group">
                <label for="matricNo">
                    Matric number <span class="label-hint">(10 digits)</span>
                </label>
                <input type="text" id="matricNo" name="matricNo"
                       class="input-field @error('matricNo') input-error @enderror"
                       value="{{ old('matricNo') }}" inputmode="numeric" maxlength="10"
                       placeholder="2021456789" required>
                <span class="error-msg @error('matricNo') show @enderror" id="matric_noError">
                    @error('matricNo'){{ $message }}@enderror
                </span>
            </div>

            {{-- --- EMAIL --- --}}
            <div class="form-group">
                <label for="userEmail">UiTM student email</label>
                <input type="email" id="userEmail" name="userEmail"
                       class="input-field @error('userEmail') input-error @enderror"
                       value="{{ old('userEmail') }}" autocomplete="email"
                       placeholder="name@student.uitm.edu.my" required>
                <span class="error-msg @error('userEmail') show @enderror" id="userEmailError">
                    @error('userEmail'){{ $message }}@enderror
                </span>
            </div>

            {{-- --- PASSWORD AND CONFIRMATION --- --}}
            @include('partials.password-field', [
                'id'    => 'userPass',
                'label' => 'Password',
                'hint'  => 'At least 8 characters, with letters and numbers.',
            ])

            @include('partials.password-field', [
                'id'    => 'userPass_confirmation',
                'label' => 'Confirm password',
            ])

            <button type="submit" class="btn btn-primary btn-block">Create account</button>

        </form>

        <p class="auth-live">{{ $itemCount }} {{ Str::plural('item', $itemCount) }} from {{ $sellerCount }} {{ Str::plural('seller', $sellerCount) }}, open now.</p>

    </section>

</div>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}"></script>
    <script src="{{ asset('js/market-scene.js') }}?v={{ filemtime(public_path('js/market-scene.js')) }}"></script>
    <script src="{{ asset('js/register-validation.js') }}?v={{ filemtime(public_path('js/register-validation.js')) }}"></script>
@endsection
