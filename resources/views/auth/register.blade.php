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
            Open to UiTM students. Enter your matric number and we will email a six-digit code
            to your UiTM student address.
        </p>

        <form method="POST" action="{{ route('register.store') }}" style="margin-top: 28px;">
            @csrf

            @include('partials.error-summary', ['fields' => ['userName', 'matricNo', 'roleChoice', 'userPass', 'userPass_confirmation']])

            {{-- --- FULL NAME --- --}}
            <div class="form-group">
                <label for="userName">Full name</label>
                <input type="text" id="userName" name="userName" class="input-field @error('userName') input-error @enderror"
                       value="{{ old('userName') }}" autocomplete="name" data-autofocus required>
                <span class="error-msg @error('userName') show @enderror" id="userNameError">
                    @error('userName'){{ $message }}@enderror
                </span>
            </div>

            {{-- --- MATRIC NUMBER (the email is built from it) --- --}}
            <div class="form-group">
                <label for="matricNo">
                    Matric number <span class="label-hint">(10 digits)</span>
                </label>
                <input type="text" id="matricNo" name="matricNo"
                       class="input-field @error('matricNo') input-error @enderror"
                       value="{{ old('matricNo') }}" inputmode="numeric" maxlength="10"
                       placeholder="2021456789" autocomplete="username" required>
                <span class="error-msg @error('matricNo') show @enderror" id="matricNoError">
                    @error('matricNo'){{ $message }}@enderror
                </span>
                <p class="email-preview" id="emailPreview" aria-live="polite">
                    Your code goes to <strong><span data-email-matric>{{ old('matricNo') ?: 'your matric' }}</span>@student.uitm.edu.my</strong>
                </p>
            </div>

            {{-- --- WHAT THEY WANT TO DO: a student is a buyer, a seller or both --- --}}
            <fieldset id="roleChoice" class="form-group role-choice @error('roleChoice') has-error @enderror">
                <legend>I want to</legend>
                <div class="role-choice-grid">
                    @foreach ([
                        'buy'  => ['Buy', 'Order from other students'],
                        'sell' => ['Sell', 'Offer your goods or services'],
                        'both' => ['Both', 'Buy and sell'],
                    ] as $roleValue => [$roleTitle, $roleHint])
                        <label class="role-choice-card">
                            <input type="radio" name="roleChoice" value="{{ $roleValue }}"
                                   @checked(old('roleChoice') === $roleValue) required>
                            <span>
                                <strong>{{ $roleTitle }}</strong>
                                <small>{{ $roleHint }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                <span class="error-msg @error('roleChoice') show @enderror" id="roleChoiceError">
                    @error('roleChoice'){{ $message }}@enderror
                </span>
                <p class="label-hint role-choice-note">You can change this later in your profile.</p>
            </fieldset>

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
