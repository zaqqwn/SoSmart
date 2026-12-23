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

            @include('partials.error-summary', ['fields' => ['userName', 'defaultLocation', 'deliveryNotes']])

            <div class="form-group">
                <label for="userName">Full name</label>
                <input type="text" id="userName" name="userName"
                       class="input-field @error('userName') input-error @enderror"
                       value="{{ old('userName', $user->userName) }}" required>
                <span class="error-msg @error('userName') show @enderror">
                    @error('userName'){{ $message }}@enderror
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
                    <p class="readonly-field">{{ $user->userEmail }}</p>
                    <p class="field-hint">Verified at registration and cannot be changed.</p>
                </div>

                <div class="form-group">
                    <label>Matric number</label>
                    <p class="readonly-field">{{ $student->matricNo }}</p>
                </div>
            </div>

            <h3 class="subheading">Delivery</h3>
            <p class="field-hint">Where sellers usually find you. Shown to a seller once they accept your order.</p>

            <div class="form-group">
                <label for="defaultLocation">Usual meeting point</label>
                <input type="text" id="defaultLocation" name="defaultLocation"
                       class="input-field @error('defaultLocation') input-error @enderror"
                       value="{{ old('defaultLocation', $buyer?->defaultLocation) }}"
                       placeholder="Kolej Mawar lobby">
                <span class="error-msg @error('defaultLocation') show @enderror">
                    @error('defaultLocation'){{ $message }}@enderror
                </span>
            </div>

            <div class="form-group">
                <label for="deliveryNotes">
                    Notes <span class="label-hint">(optional)</span>
                </label>
                <textarea id="deliveryNotes" name="deliveryNotes" rows="2"
                          class="input-field @error('deliveryNotes') input-error @enderror"
                          placeholder="Call when you arrive, the gate is locked after 10pm.">{{ old('deliveryNotes', $buyer?->deliveryNotes) }}</textarea>
                <span class="error-msg @error('deliveryNotes') show @enderror">
                    @error('deliveryNotes'){{ $message }}@enderror
                </span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save details</button>
            </div>
        </form>
    </section>

    {{-- ================= BUYING AND SELLING (19 December 2026) =================
         A student is always a buyer, a seller or both. Each switch says why it
         cannot move when an unfinished order or the last-role rule holds it. --}}
    <section class="panel">
        <h2>@include('partials.ui-icon', ['name' => 'users']) Buying and selling</h2>

        <div class="role-switches">
            @foreach ([
                ['Buying', $buying, $stopBuyingReason, 'profile.roles.buying', 'Order items and post urgent requests.'],
                ['Selling', $selling, $stopSellingReason, 'profile.roles.selling', 'List items and take urgent requests.'],
            ] as [$roleName, $roleOn, $roleBlock, $roleRoute, $roleWhat])
                <div class="role-switch {{ $roleOn ? 'is-on' : '' }}">
                    <div>
                        <p class="role-switch-name">
                            {{ $roleName }}
                            <span class="role-switch-state">{{ $roleOn ? 'On' : 'Off' }}</span>
                        </p>
                        <p class="field-hint">{{ $roleWhat }}</p>
                        @if ($roleBlock)
                            <p class="field-hint role-switch-block">{{ $roleBlock }}</p>
                        @endif
                    </div>

                    @if ($roleName === 'Selling' && ! $roleOn && ! $seller?->qrCodePath)
                        <a href="#qr_code" class="btn btn-secondary">Add QR to sell</a>
                    @else
                        <form method="POST" action="{{ route($roleRoute) }}">
                            @csrf
                            <button type="submit" class="btn {{ $roleOn ? 'btn-secondary' : 'btn-primary' }}"
                                    @disabled($roleBlock)>
                                {{ $roleOn ? 'Stop '.strtolower($roleName) : 'Start '.strtolower($roleName) }}
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- ================= TELEGRAM (19 December 2026) ================= --}}
    <section class="panel">
        <h2>@include('partials.ui-icon', ['name' => 'bell']) Notifications</h2>

        @if ($user->telegramChatID)
            <p class="qr-status">Telegram connected</p>
            <p class="field-hint">SoSmart sends your order and request updates to your Telegram.</p>

            <form method="POST" action="{{ route('profile.telegram.test') }}" style="margin-top: 14px;">
                @csrf
                <button type="submit" class="btn btn-secondary">@include('partials.ui-icon', ['name' => 'send']) Send test message</button>
            </form>
        @else
            <p class="field-hint">Telegram is not connected.</p>
            <a href="{{ route('setup.telegram') }}" class="btn btn-primary" style="margin-top: 14px;">Connect Telegram</a>
        @endif
    </section>

    {{-- ================= SELLING ================= --}}
    <section class="panel">
        <h2>@include('partials.ui-icon', ['name' => 'store']) Selling</h2>

        @if ($seller?->qrCodePath)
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
                'message' => 'Upload one before you publish an item. Buyers need it to pay you.',
            ])
        @endif

        {{-- enctype is required for a file to be sent at all. Without it the
             browser posts only the file NAME, and the upload arrives empty. --}}
        <form method="POST" action="{{ route('profile.qr') }}" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label for="qr_code">
                    {{ $seller?->qrCodePath ? 'Replace your QR' : 'Upload your DuitNow QR' }}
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
            Only offered once the seller row exists. isAvailable governs
            urgent request targeting alone - it does not hide items.
        --}}
        @if ($seller)
            <form method="POST" action="{{ route('profile.availability') }}" class="availability-form">
                @csrf

                {{-- The hidden field means an unchecked box still submits a
                     value. An unchecked checkbox sends nothing at all, so
                     without this, switching urgent requests off would submit
                     nothing and boolean() would read it as false by accident
                     rather than by intent. --}}
                <input type="hidden" name="isAvailable" value="0">

                {{-- Text on the left, the switch centred against it on the
                     right. The <label> wraps only the checkbox, so clicking
                     the paragraph does not toggle it by mistake. --}}
                <div class="setting-row">
                    <div class="setting-text">
                        <h3 class="subheading">Urgent requests</h3>
                        <p class="field-hint">
                            When this is on, urgent requests in your categories are sent to you.
                            Turning it off does not hide your items &mdash; you can still be
                            ordered from normally.
                        </p>
                    </div>

                    <label class="setting-switch">
                        <input type="checkbox" name="isAvailable" value="1"
                               {{ $seller->isAvailable ? 'checked' : '' }}>
                        <span class="visually-hidden">Send me urgent requests</span>
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-secondary">Save preference</button>
                </div>
            </form>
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
        @if ($errors->hasAny(['current_password', 'userPass'])) data-open @endif>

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
            'id'    => 'userPass',
            'label' => 'New password',
            'hint'  => 'At least 8 characters, with letters and numbers.',
        ])

        @include('partials.password-field', [
            'id'    => 'userPass_confirmation',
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
@endsection
