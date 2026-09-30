@extends('layouts.app')

@section('title', 'Notifications')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/notifications.css') }}?v={{ filemtime(public_path('css/notifications.css')) }}">
@endsection

@section('content')

<div class="wrapper notification-shell">

    {{-- ================= INBOX HEADING ================= --}}
    <header class="notification-header">
        <div>
            <span class="eyebrow-label">Your activity</span>
            <h1>Notifications</h1>
            <p class="notification-count-summary">
                @if ($unreadCount > 0)
                    <strong>{{ $unreadCount }}</strong> unread update{{ $unreadCount === 1 ? '' : 's' }}
                    <span aria-hidden="true">&middot;</span>
                    {{ $allCount }} total
                @elseif ($allCount > 0)
                    You are all caught up <span aria-hidden="true">&middot;</span> {{ $allCount }} earlier update{{ $allCount === 1 ? '' : 's' }}
                @else
                    Emergency requests, offers and order updates will appear here.
                @endif
            </p>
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
    </header>

    {{-- This is the dependable in-app record. It deliberately does not claim
         that push delivery exists because web push is still future work. --}}
    <aside class="notification-reliability" aria-label="How notifications work">
        <span class="notification-reliability-icon">
            @include('partials.ui-icon', ['name' => 'shield'])
        </span>
        <p>
            <strong>Always stored in your inbox.</strong>
            Every emergency broadcast, offer and order alert remains available here after you leave the page.
        </p>
    </aside>

    {{-- Links make each filtered inbox bookmarkable and keep filtering a GET. --}}
    <nav class="category-tabs" aria-label="Filter notifications">
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
           class="category-tab @if ($filter === 'unread') is-active @endif">
            @include('partials.ui-icon', ['name' => 'bell'])
            Unread <span class="tab-count">{{ $unreadCount }}</span>
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
           class="category-tab @if ($filter === 'all') is-active @endif">
            @include('partials.ui-icon', ['name' => 'inbox'])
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

        <div class="notification-list" aria-label="Notification activity">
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
                                    <span class="notification-state">
                                        <span class="notification-unread-dot" aria-hidden="true"></span>
                                        Unread
                                    </span>
                                @else
                                    <span class="notification-state notification-state-read">Read</span>
                                @endif
                            </span>
                            <span class="notification-body">{{ $display['body'] }}</span>
                        </span>

                        <span class="notification-meta">
                            <time class="notification-time"
                                  datetime="{{ $notification->created_at?->toIso8601String() }}"
                                  title="{{ $notification->created_at?->format('j M Y, g:ia') }}">
                                {{ $notification->created_at?->diffForHumans() }}
                            </time>
                            <span class="notification-action">
                                {{ $display['action'] }}
                                <span aria-hidden="true">&rarr;</span>
                            </span>
                        </span>
                    </button>
                </form>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $notifications])

    @endif

</div>

@endsection
