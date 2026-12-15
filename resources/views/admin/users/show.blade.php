@extends('layouts.admin')

@section('title', $managedUser->userName)

@section('content')

<div class="admin-back-link">
    <a href="{{ route('admin.users.index') }}">&larr; Back to user accounts</a>
</div>

@php
    $initials = collect(preg_split('/\s+/', trim($managedUser->userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<section class="admin-profile-head">
    <span class="admin-profile-avatar">{{ $initials }}</span>
    <div class="admin-profile-title">
        <span class="eyebrow-label">{{ $managedUser->isAdmin() ? 'Administrator account' : 'Student account' }}</span>
        <h1>{{ $managedUser->userName }}</h1>
        <p>{{ $managedUser->userEmail }}</p>
        @include('partials.account-status', ['status' => $managedUser->accountStatus])
    </div>

    @if ($managedUser->isStudent())
        <div class="admin-profile-action">
            @if ($managedUser->accountStatus === 'unverified')
                <button type="button" class="btn btn-primary" data-dialog="verifyUserDialog">
                    @include('partials.ui-icon', ['name' => 'check']) Verify account
                </button>
            @elseif ($managedUser->accountStatus === 'verified' && $suspensionBlock)
                @include('admin.partials.action-on-hold', [
                    'action' => 'Suspend account',
                    'reason' => $suspensionBlock,
                    'link' => route('admin.orders.index', ['q' => $managedUser->userEmail]),
                    'linkText' => 'See their orders',
                ])
            @elseif ($managedUser->accountStatus === 'verified')
                <button type="button" class="btn btn-danger" data-dialog="suspendUserDialog">
                    @include('partials.ui-icon', ['name' => 'warning']) Suspend account
                </button>
            @elseif ($managedUser->accountStatus === 'suspended')
                <button type="button" class="btn btn-primary" data-dialog="reactivateUserDialog">
                    @include('partials.ui-icon', ['name' => 'shield']) Reactivate account
                </button>
            @endif
        </div>
    @endif
</section>

<div class="admin-profile-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">
            @include('partials.ui-icon', ['name' => 'user'])
            <h2>Identity</h2>
        </div>
        <dl class="admin-detail-list">
            <div><dt>Full name</dt><dd>{{ $managedUser->userName }}</dd></div>
            <div><dt>Email address</dt><dd>{{ $managedUser->userEmail }}</dd></div>
            @if ($student)
                <div><dt>Matric number</dt><dd>{{ $student->matricNo }}</dd></div>
            @elseif ($managedUser->admin)
                <div><dt>Staff ID</dt><dd>{{ $managedUser->admin->staffID }}</dd></div>
            @endif
            <div><dt>Account type</dt><dd>{{ ucfirst($managedUser->role) }}</dd></div>
            <div>
                <dt>Email verified</dt>
                <dd>{{ $managedUser->userVerifiedAt?->format('j M Y, g:ia') ?? 'Not yet verified' }}</dd>
            </div>
        </dl>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head">
            @include('partials.ui-icon', ['name' => 'shield'])
            <h2>Access and roles</h2>
        </div>
        <div class="admin-role-summary">
            @if ($managedUser->isAdmin())
                <span class="role-card is-active">Administrator</span>
                <p>Administrator accounts cannot be verified, suspended or reactivated here.</p>
            @else
                <span class="role-card @if ($buyer) is-active @endif">Buyer {{ $buyer ? 'enabled' : 'not enabled' }}</span>
                <span class="role-card @if ($seller) is-active @endif">Seller {{ $seller ? 'enabled' : 'not enabled' }}</span>
                @if ($seller)
                    <p>Urgent requests: <strong>{{ $seller->isAvailable ? 'accepting matching requests' : 'opted out' }}</strong></p>
                @endif
            @endif
        </div>
    </section>
</div>

@if ($managedUser->isStudent())
    <section class="admin-panel admin-activity-panel">
        <div class="admin-panel-head">
            @include('partials.ui-icon', ['name' => 'grid'])
            <h2>Marketplace activity</h2>
        </div>
        <div class="admin-stat-grid">
            <div><strong>{{ $stats['orders_placed'] }}</strong><span>Orders placed</span></div>
            <div><strong>{{ $stats['urgentRequests'] }}</strong><span>Urgent requests posted</span></div>
            <div><strong>{{ $stats['items'] }}</strong><span>Items</span></div>
            <div><strong>{{ $stats['orders_received'] }}</strong><span>Orders received</span></div>
            <div>
                <strong>{{ $stats['rating'] === null ? '—' : number_format($stats['rating'], 1) }}</strong>
                <span>Seller rating ({{ $stats['reviews'] }} reviews)</span>
            </div>
        </div>

        @if ($buyer?->defaultLocation || $buyer?->deliveryNotes)
            <div class="admin-delivery-summary">
                <strong>Saved buyer delivery details</strong>
                <p>{{ $buyer->defaultLocation ?: 'No default location' }}</p>
                @if ($buyer->deliveryNotes)<p>{{ $buyer->deliveryNotes }}</p>@endif
            </div>
        @endif
    </section>
@endif

{{-- ================= STATUS CONFIRMATION ================= --}}
@if ($managedUser->isStudent() && $managedUser->accountStatus === 'unverified')
    <dialog id="verifyUserDialog" class="modal confirm-modal" aria-labelledby="verify-user-title">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'check'])</span>
            <div><span class="eyebrow-label">Administrative verification</span><h2 id="verify-user-title">Verify this account?</h2></div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>
        <div class="modal-body confirm-modal-body">
            <p>This confirms that <strong>{{ $managedUser->userName }}</strong> is allowed to use the student marketplace without completing OTP verification.</p>
            <div class="confirm-modal-note">@include('partials.ui-icon', ['name' => 'shield']) Use this only after checking the student's UiTM identity.</div>
            <form method="POST" action="{{ route('admin.users.verify', $managedUser) }}" class="modal-actions">
                @csrf
                <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Verify account</button>
            </form>
        </div>
    </dialog>
@elseif ($managedUser->isStudent() && $managedUser->accountStatus === 'verified' && ! $suspensionBlock)
    <dialog id="suspendUserDialog" class="modal confirm-modal confirm-modal-danger" aria-labelledby="suspend-user-title">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'warning'])</span>
            <div><span class="eyebrow-label">Remove marketplace access</span><h2 id="suspend-user-title">Suspend this account?</h2></div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>
        <div class="modal-body confirm-modal-body">
            <p><strong>{{ $managedUser->userName }}</strong> will be unable to log in. An existing session ends on its next protected request.</p>
            <div class="confirm-modal-note">@include('partials.ui-icon', ['name' => 'warning']) Existing marketplace records remain for transaction history and can be restored by reactivating the account.</div>
            <form method="POST" action="{{ route('admin.users.suspend', $managedUser) }}" class="modal-actions">
                @csrf
                <button type="button" class="btn btn-secondary" data-close>Keep active</button>
                <button type="submit" class="btn btn-danger">Suspend account</button>
            </form>
        </div>
    </dialog>
@elseif ($managedUser->isStudent() && $managedUser->accountStatus === 'suspended')
    <dialog id="reactivateUserDialog" class="modal confirm-modal" aria-labelledby="reactivate-user-title">
        <div class="modal-head confirm-modal-head">
            <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'shield'])</span>
            <div><span class="eyebrow-label">Restore marketplace access</span><h2 id="reactivate-user-title">Reactivate this account?</h2></div>
            <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        </div>
        <div class="modal-body confirm-modal-body">
            <p><strong>{{ $managedUser->userName }}</strong> will return to Verified status and may log in again.</p>
            <form method="POST" action="{{ route('admin.users.reactivate', $managedUser) }}" class="modal-actions">
                @csrf
                <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Reactivate account</button>
            </form>
        </div>
    </dialog>
@endif

@endsection

@section('scripts')
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
@endsection
