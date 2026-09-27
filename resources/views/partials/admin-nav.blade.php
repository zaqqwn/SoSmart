<header class="admin-topbar">
    <a href="{{ route('admin.dashboard') }}" class="admin-brand">
        <span class="admin-brand-mark">SM</span>
        <span>
            <strong>Student Marketplace</strong>
            <small>Administrator workspace</small>
        </span>
    </a>

    <div class="admin-account">
        <span class="admin-account-icon">@include('partials.ui-icon', ['name' => 'shield'])</span>
        <span>
            <strong>{{ auth()->user()->name }}</strong>
            <small>{{ auth()->user()->admin?->staff_id ?? 'Administrator' }}</small>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary admin-logout">Log out</button>
        </form>
    </div>
</header>
