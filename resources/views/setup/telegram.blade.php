@extends('layouts.guest')

@section('title', 'Connect Telegram')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/market-scene.css') }}?v={{ filemtime(public_path('css/market-scene.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@endsection

@section('content')

{{-- Required before the marketplace opens (19 December 2026): the SoSmart bot
     is how a student hears about an order or a request while the site is closed. --}}
<div class="auth-scene market-scene" data-scene>

@include('partials.market-scene')

<div class="auth-shell auth-shell-single">

    <section class="auth-card">

        <h1>Connect Telegram</h1>
        <p class="page-intro">
            SoSmart messages you on Telegram when someone orders from you or your order moves,
            so you never miss one. Telegram only. You don't need to reply.
        </p>

        {{-- A preview of what will arrive, so the student knows what they are agreeing to. --}}
        <div class="tg-preview" aria-hidden="true">
            <span class="tg-preview-avatar">S</span>
            <div class="tg-preview-bubble">
                <strong>SoSmart</strong>
                <span>🛒 NEW ORDER<br>Nasi lemak ayam - 2 from Arif.<br>Accept or decline it on SoSmart.</span>
            </div>
        </div>

        @include('partials.flash-messages')

        @error('telegram')
            @include('partials.alert', ['type' => 'danger', 'title' => 'Not connected yet', 'message' => $message])
        @enderror

        @if (empty($botUsername))
            @include('partials.alert', [
                'type' => 'warning',
                'title' => 'Bot not set up',
                'message' => 'TELEGRAM_BOT_USERNAME and TELEGRAM_BOT_TOKEN are missing from .env.',
            ])
        @endif

        <ol class="tg-steps">
            <li>
                <span class="tg-step-text">Open the SoSmart bot</span>
                <a href="{{ $linkUrl }}" target="_blank" rel="noopener" class="btn btn-primary btn-block">
                    Open {{ '@'.$botUsername }} in Telegram
                </a>
            </li>
            <li>
                <span class="tg-step-text">Tap <strong>Start</strong> at the bottom of the chat</span>
            </li>
            <li>
                <span class="tg-step-text">Come back here</span>
                <form method="POST" action="{{ route('setup.telegram.check') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-block">I've pressed Start</button>
                </form>
            </li>
        </ol>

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
