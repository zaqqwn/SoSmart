@extends('layouts.guest')

@section('title', 'Log in')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@endsection

@section('nav')
    <span class="nav-text">No account?</span>
    <a href="{{ route('register') }}" class="nav-link">Register</a>
@endsection

@section('content')

<div class="wrapper-narrow">

    <h1>Log in</h1>
    <p class="page-intro">Welcome back to the campus marketplace.</p>

    @if (session('status'))
        <div class="alert alert-success" style="margin-top: 20px;">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" style="margin-top: 24px;">
        @csrf

        {{-- --- EMAIL --- --}}
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   class="input-field @error('email') input-error @enderror"
                   value="{{ old('email') }}" autocomplete="email" autofocus required>
            <span class="error-msg @error('email') show @enderror" id="emailError">
                @error('email'){{ $message }}@enderror
            </span>
        </div>

        {{-- --- PASSWORD --- --}}
        @include('partials.password-field', [
            'id'           => 'password',
            'label'        => 'Password',
            'autocomplete' => 'current-password',
        ])

        <button type="submit" class="btn btn-primary btn-block">Log in</button>

    </form>

</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}"></script>
@endsection
