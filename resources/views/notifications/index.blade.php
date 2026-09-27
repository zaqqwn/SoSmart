@extends('layouts.app')

@section('title', 'Notifications')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}?v={{ filemtime(public_path('css/notifications.css')) }}">
@endsection

@section('content')

<div class="wrapper">

    <div class="notification-header">
        <div>
            <span class="eyebrow-label">UC05 &middot; Your inbox</span>
            <h1>Notifications</h1>
            <p class="page-intro">Updates about emergency requests, offers and orders.</p>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    @include('partials.ui-icon', ['name' => 'check'])
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    {{-- Links make each filtered inbox bookmarkable and keep filtering a GET. --}}
    <nav class="category-tabs" aria-label="Filter notifications">
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
           class="category-tab @if ($filter === 'unread') is-active @endif">
            Unread <span class="tab-count">{{ $unreadCount }}</span>
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">
            All <span class="tab-count">{{ $allCount }}</span>
        </a>
    </nav>

    @if ($notifications->isEmpty())

        <div class="empty-state notification-empty">
            <span class="empty-state-icon">@include('partials.ui-icon', ['name' => 'bell'])</span>
            <h2>{{ $filter === 'unread' ? 'You are all caught up' : 'No notifications yet' }}</h2>
            <p>
                @if ($filter === 'unread' && $allCount > 0)
                    There are no unread updates. Your earlier notifications are still available.
                @else
                    Updates about broadcasts and orders will appear here.
                @endif
            </p>
            @if ($filter === 'unread' && $allCount > 0)
                <a href="{{ route('notifications.index', ['filter' => 'all']) }}" class="btn btn-secondary">View earlier notifications</a>
            @else
                <a href="{{ route('browse') }}" class="btn btn-primary">Browse the marketplace</a>
            @endif
        </div>

    @else

        <div class="notification-list">
            @foreach ($notifications as $item)
                @php
                    $notification = $item['record'];
                    $display = $item['display'];
                @endphp

                {{-- Opening also acknowledges the event, so this is a POST form
                     rather than a GET link that changes read_at as a side effect. --}}
                <form method="POST" action="{{ route('notifications.open', $notification->id) }}"
                      class="notification-card @if ($notification->read_at === null) is-unread @endif">
                    @csrf
                    <button type="submit" class="notification-open">
                        <span class="notification-symbol notification-symbol-{{ $display['kind'] }}">
                            @include('partials.ui-icon', [
                                'name' => match ($display['kind']) {
                                    'broadcast' => 'broadcast',
                                    'accepted' => 'check',
                                    'response' => 'send',
                                    default => 'bell',
                                },
                            ])
                        </span>

                        <span class="notification-content">
                            <span class="notification-title-row">
                                <strong>{{ $display['title'] }}</strong>
                                @if ($notification->read_at === null)
                                    <span class="notification-state">New</span>
                                @else
                                    <span class="notification-state notification-state-read">Read</span>
                                @endif
                            </span>
                            <span class="notification-body">{{ $display['body'] }}</span>
                            <span class="notification-time"
                                  title="{{ $notification->created_at?->format('j M Y, g:ia') }}">
                                {{ $notification->created_at?->diffForHumans() }}
                            </span>
                        </span>

                        <span class="notification-action">
                            {{ $display['action'] }}
                            <span aria-hidden="true">&rarr;</span>
                        </span>
                    </button>
                </form>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $notifications])

    @endif

</div>

@endsection
