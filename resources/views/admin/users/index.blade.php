@extends('layouts.admin')

@section('title', 'Users')

@section('content')

<div class="admin-page-head">
    <div>
        <h1>Users</h1>
        <p class="page-intro">Verify genuine student accounts, suspend misuse and restore access.</p>
    </div>
    <div class="admin-total">
        <strong>{{ $counts['all'] }}</strong>
        <span>Total accounts</span>
    </div>
</div>

{{-- ================= SEARCH ================= --}}
<form method="GET" action="{{ route('admin.users.index') }}" class="admin-search">
    <input type="hidden" name="status" value="{{ $filter }}">
    <label for="userSearch" class="visually-hidden">Search users</label>
    <span class="admin-search-icon">@include('partials.ui-icon', ['name' => 'search'])</span>
    <input type="search" id="userSearch" name="q" class="input-field"
           value="{{ $term }}" maxlength="100"
           placeholder="Search name, email, matric or staff ID">
    <button type="submit" class="btn btn-primary">Search</button>
    @if ($term !== '')
        <a href="{{ route('admin.users.index', ['status' => $filter]) }}" class="btn btn-secondary">Clear</a>
    @endif
</form>

{{-- ================= STATUS FILTERS ================= --}}
<nav class="category-tabs filter-tabs admin-filter-tabs" aria-label="Filter accounts by status">
    @foreach (['all' => 'All', 'verified' => 'Verified', 'unverified' => 'Unverified', 'suspended' => 'Suspended'] as $value => $label)
        <a href="{{ route('admin.users.index', array_filter(['status' => $value, 'q' => $term])) }}"
           class="category-tab @if ($filter === $value) is-active @endif">
            {{ $label }} <span class="tab-count">{{ $counts[$value] }}</span>
        </a>
    @endforeach
</nav>

{{-- ================= ACCOUNT TABLE ================= --}}
@if ($users->isEmpty())
    <div class="empty-state">
        <h2>No accounts found</h2>
        <p>Try another name, email, identifier or account status.</p>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Show all accounts</a>
    </div>
@else
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Identifier</th>
                    <th>Access</th>
                    <th>Status</th>
                    <th><span class="visually-hidden">Action</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    @php
                        $initials = collect(preg_split('/\s+/', trim($user->userName)))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('');
                    @endphp
                    <tr>
                        <td>
                            <div class="admin-user-cell">
                                <span class="admin-avatar">{{ $initials }}</span>
                                <span>
                                    <strong>{{ $user->userName }}</strong>
                                    <small>{{ $user->userEmail }}</small>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="admin-identifier">
                                {{ $user->isStudent() ? $user->student?->matricNo : $user->admin?->staffID }}
                            </span>
                        </td>
                        <td>
                            <div class="role-pills">
                                @if ($user->isAdmin())
                                    <span class="role-pill role-pill-admin">Admin</span>
                                @else
                                    @if ($user->student?->buyer)<span class="role-pill">Buyer</span>@endif
                                    @if ($user->student?->seller)<span class="role-pill">Seller</span>@endif
                                @endif
                            </div>
                        </td>
                        <td>@include('partials.account-status', ['status' => $user->accountStatus])</td>
                        <td class="admin-table-action">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-secondary btn-small">
                                View profile
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $users])
@endif

@endsection
