@extends('layouts.guest')

@section('title', 'Set up selling')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/market-scene.css') }}?v={{ filemtime(public_path('css/market-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@endsection

@section('content')

{{-- After Connect Telegram, for a student who chose Sell or Both (19 December 2026). --}}
<div class="auth-scene market-scene" data-scene>

@include('partials.market-scene')

<div class="auth-shell auth-shell-single">

    <section class="auth-card">

        <h1>Set up your stall</h1>
        <p class="page-intro">
            Buyers pay you by scanning your DuitNow QR, so add it before you sell.
            Take a screenshot of the QR in your banking app.
        </p>

        @include('partials.flash-messages')

        <form method="POST" action="{{ route('setup.selling.store') }}" enctype="multipart/form-data" style="margin-top: 24px;">
            @csrf

            <div class="form-group">
                <label for="qr_code">Your DuitNow QR</label>
                <input type="file" id="qr_code" name="qr_code" accept="image/png,image/jpeg"
                       class="input-field @error('qr_code') input-error @enderror" required>
                <span class="error-msg @error('qr_code') show @enderror" id="qr_codeError">
                    @error('qr_code'){{ $message }}@enderror
                </span>
                <p class="field-hint">JPG or PNG, up to 2MB. Only buyers paying you can see it.</p>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Save QR and start selling</button>
        </form>

        @if ($canSkip)
            <p class="form-footnote">
                <a href="{{ route('browse') }}">Skip for now</a>. You can add it later in your profile.
            </p>
        @else
            <form method="POST" action="{{ route('setup.selling.buy-instead') }}" class="form-divider">
                @csrf
                <button type="submit" class="btn btn-secondary btn-block">I only want to buy for now</button>
            </form>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="form-footnote">
            @csrf
            Wrong account? <button type="submit" class="link-button">Log out</button>
        </form>

    </section>

</div>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/market-scene.js') }}?v={{ filemtime(public_path('js/market-scene.js')) }}"></script>
@endsection
