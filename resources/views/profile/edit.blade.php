@extends('layouts.app')

@section('title', 'Profile')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ filemtime(public_path('css/profile.css')) }}">
@endsection

@section('content')

<div class="wrapper-medium">

    <div class="browse-header">
        <h1>Your profile</h1>
        <p class="page-intro">Your details, your password, and how you get paid.</p>
    </div>

    {{-- ================= TRADER CARD ================= --}}
    @include('partials.trader-card')

    {{-- ================= YOUR DETAILS ================= --}}
    <section class="panel">
        <h2>@include('partials.ui-icon', ['name' => 'user']) Your details</h2>

        <form method="POST" action="{{ route('profile.details') }}">
            @csrf

            @include('partials.error-summary', ['fields' => ['name', 'default_delivery_location', 'delivery_notes']])

            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name"
                       class="input-field @error('name') input-error @enderror"
                       value="{{ old('name', $user->name) }}" required>
                <span class="error-msg @error('name') show @enderror">
                    @error('name'){{ $message }}@enderror
                </span>
            </div>

            {{--
                Email and matric number are shown but not editable. The email
                was proved by OTP at registration, and the matric number is
                issued by the university. Neither is in any $fillable, so a
                hand edited form could not change them either.
            --}}
            <div class="form-row">
                <div class="form-group">
                    <label>UiTM email</label>
                    <p class="readonly-field">{{ $user->email }}</p>
                    <p class="field-hint">Verified at registration and cannot be changed.</p>
                </div>

                <div class="form-group">
                    <label>Matric number</label>
                    <p class="readonly-field">{{ $student->matric_no }}</p>
                    <p class="field-hint">Issued by the university.</p>
                </div>
            </div>

            <h3 class="subheading">Delivery</h3>
            <p class="field-hint">Where sellers usually find you. Shown to a seller once they accept your order.</p>

            <div class="form-group">
                <label for="default_delivery_location">Usual meeting point</label>
                <input type="text" id="default_delivery_location" name="default_delivery_location"
                       class="input-field @error('default_delivery_location') input-error @enderror"
                       value="{{ old('default_delivery_location', $buyer?->default_delivery_location) }}"
                       placeholder="Kolej Mawar lobby">
                <span class="error-msg @error('default_delivery_location') show @enderror">
                    @error('default_delivery_location'){{ $message }}@enderror
                </span>
            </div>

            <div class="form-group">
                <label for="delivery_notes">
                    Notes <span class="label-hint">(optional)</span>
                </label>
                <textarea id="delivery_notes" name="delivery_notes" rows="2"
                          class="input-field @error('delivery_notes') input-error @enderror"
                          placeholder="Call when you arrive, the gate is locked after 10pm.">{{ old('delivery_notes', $buyer?->delivery_notes) }}</textarea>
                <span class="error-msg @error('delivery_notes') show @enderror">
                    @error('delivery_notes'){{ $message }}@enderror
                </span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save details</button>
            </div>
        </form>
    </section>

    {{-- ================= SELLING ================= --}}
    <section class="panel">
        <h2>@include('partials.ui-icon', ['name' => 'store']) Selling</h2>

        @if ($seller?->qr_code_path)
            {{-- The QR itself is clipped to the trader card at the top. --}}
            <div class="qr-current">
                <p class="qr-status">Your DuitNow QR is on file.</p>
                <p class="field-hint">
                    Buyers scan the one clipped to your card above. Replace it below if your bank details change.
                </p>
            </div>
        @else
            @include('partials.alert', [
                'type' => 'warning',
                'title' => 'No DuitNow QR yet',
                'message' => 'Upload one before you publish a listing. Buyers need it to pay you.',
            ])
        @endif

        {{-- enctype is required for a file to be sent at all. Without it the
             browser posts only the file NAME, and the upload arrives empty. --}}
        <form method="POST" action="{{ route('profile.qr') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="qr_code">
                    {{ $seller?->qr_code_path ? 'Replace your QR' : 'Upload your DuitNow QR' }}
                    <span class="label-hint">(JPG or PNG, up to 2MB)</span>
                </label>
                <input type="file" id="qr_code" name="qr_code" accept="image/jpeg,image/png"
                       class="input-field @error('qr_code') input-error @enderror" required>
                <span class="error-msg @error('qr_code') show @enderror">
                    @error('qr_code'){{ $message }}@enderror
                </span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save QR code</button>
            </div>
        </form>

        {{--
            Only offered once the seller row exists. is_available governs
            urgent request targeting alone - it does not hide listings.
        --}}
        @if ($seller)
            <form method="POST" action="{{ route('profile.availability') }}" class="availability-form">
                @csrf

                {{-- The hidden field means an unchecked box still submits a
                     value. An unchecked checkbox sends nothing at all, so
                     without this, switching urgent requests off would submit
                     nothing and boolean() would read it as false by accident
                     rather than by intent. --}}
                <input type="hidden" name="is_available" value="0">

                {{-- Text on the left, the switch centred against it on the
                     right. The <label> wraps only the checkbox, so clicking
                     the paragraph does not toggle it by mistake. --}}
                <div class="setting-row">
                    <div class="setting-text">
                        <h3 class="subheading">Urgent requests</h3>
                        <p class="field-hint">
                            When this is on, urgent requests in your categories are sent to you.
                            Turning it off does not hide your listings &mdash; you can still be
                            ordered from normally.
                        </p>
                    </div>

                    <label class="setting-switch">
                        <input type="checkbox" name="is_available" value="1"
                               {{ $seller->is_available ? 'checked' : '' }}>
                        <span class="visually-hidden">Send me urgent requests</span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-secondary">Save preference</button>
                </div>
            </form>

            {{-- Notification setting: phone alerts for matching urgent requests. --}}
            @include('partials.push-settings')
        @endif
    </section>

    {{-- ================= PASSWORD ================= --}}
    {{-- Changing a password is rare, so it is one row that opens a dialog
         rather than three boxes taking up the page every visit. --}}
    <section class="panel panel-trigger-only">
        <button type="button" class="panel-trigger" data-dialog="passwordDialog">
            <span class="panel-trigger-text">
                <span class="panel-trigger-title">Change password</span>
                <span class="field-hint">Update the password you use to sign in.</span>
            </span>
            <span class="chevron" aria-hidden="true">&rsaquo;</span>
        </button>
    </section>

</div>

{{--
    <dialog> is a real HTML element, so the browser handles the overlay, the
    dimmed backdrop, trapping the keyboard inside the box and closing on Esc.
    No library and no framework - only showModal() and close() are ours.

    data-open is present when the last submit failed validation. Without it the
    page would reload with the dialog shut and the student would never see why
    their password was rejected.
--}}
<dialog id="passwordDialog" class="modal"
        @if ($errors->hasAny(['current_password', 'password'])) data-open @endif>

    <div class="modal-head">
        <h2>Change password</h2>
        <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
    </div>

    <form method="POST" action="{{ route('profile.password') }}" class="modal-body">
        @csrf

        @include('partials.password-field', [
            'id'           => 'current_password',
            'label'        => 'Current password',
            'autocomplete' => 'current-password',
        ])

        @include('partials.password-field', [
            'id'    => 'password',
            'label' => 'New password',
            'hint'  => 'At least 8 characters, with letters and numbers.',
        ])

        @include('partials.password-field', [
            'id'    => 'password_confirmation',
            'label' => 'Confirm new password',
        ])

        <div class="form-actions">
            <button type="button" class="btn btn-secondary" data-close>Cancel</button>
            <button type="submit" class="btn btn-primary">Change password</button>
        </div>
    </form>

</dialog>

@endsection

@section('scripts')
    <script src="{{ asset('js/password-toggle.js') }}?v={{ filemtime(public_path('js/password-toggle.js')) }}"></script>
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
    <script src="{{ asset('js/trader-card.js') }}?v={{ filemtime(public_path('js/trader-card.js')) }}"></script>
    @if ($seller)
        <script src="{{ asset('js/push-settings.js') }}?v={{ filemtime(public_path('js/push-settings.js')) }}" defer></script>
    @endif
@endsection
