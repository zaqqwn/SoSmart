@extends('layouts.guest')

@section('title', 'Verify your email')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/market-scene.css') }}?v={{ filemtime(public_path('css/market-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@endsection

@section('content')

{{-- The form stands in the pasar malam (partials/market-scene, auth.css). --}}
<div class="auth-scene market-scene" data-scene>

@include('partials.market-scene')

<div class="auth-shell auth-shell-single">

    <section class="auth-card">

        <h1>Check your email</h1>
        <p class="page-intro">
            We sent a six-digit code to <span class="otp-email">{{ $email }}</span>.
            It expires in {{ \App\Services\EmailOtp::TTL_MINUTES }} minutes.
        </p>

        @if (session('status'))
            @include('partials.alert', [
                'type' => 'success',
                'title' => 'Code sent',
                'message' => session('status'),
                'flash' => true,
            ])
        @endif

        @if ($expired)
            @include('partials.alert', [
                'type' => 'danger',
                'title' => 'Code expired',
                'message' => 'That code has expired or been used up. Request a new one below.',
            ])
        @endif

        {{-- --- ENTER THE CODE --- --}}
        <form method="POST" action="{{ route('verify.submit') }}" style="margin-top: 24px;">
            @csrf

            <div class="form-group">
                <label for="code">Verification code</label>
                <input type="text" id="code" name="code"
                       class="input-field otp-input @error('code') input-error @enderror"
                       inputmode="numeric" autocomplete="one-time-code"
                       maxlength="{{ \App\Services\EmailOtp::LENGTH }}"
                       placeholder="000000" autofocus required>
                <span class="error-msg @error('code') show @enderror" id="codeError">
                    @error('code'){{ $message }}@enderror
                </span>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Verify and continue</button>
        </form>

        {{-- --- ASK FOR A NEW CODE --- --}}
        <form method="POST" action="{{ route('verify.resend') }}" class="form-divider">
            @csrf
            <button type="submit" class="btn btn-secondary btn-block">Send me a new code</button>
        </form>

        <p class="form-footnote">
            Wrong address? <a href="{{ route('register') }}">Start again</a>.
        </p>

    </section>

</div>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/market-scene.js') }}?v={{ filemtime(public_path('js/market-scene.js')) }}"></script>
@endsection
