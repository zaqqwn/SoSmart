<header class="admin-topbar">
    <a href="{{ route('admin.dashboard') }}" class="admin-brand" aria-label="SoSmart administration dashboard">
        @include('partials.brand-logo', ['class' => 'admin-brand-logo'])
        <span>
            <strong class="admin-brand-name">SoSmart</strong>
            <small>Administrator workspace</small>
        </span>
    </a>

    <div class="admin-account">
        <span class="admin-account-icon">@include('partials.ui-icon', ['name' => 'shield'])</span>
        <span>
            <strong>{{ auth()->user()->userName }}</strong>
            <small>{{ auth()->user()->admin?->staffID ?? 'Administrator' }}</small>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary admin-logout">Log out</button>
        </form>
    </div>
</header>
