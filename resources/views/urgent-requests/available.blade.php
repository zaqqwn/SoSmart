@extends('layouts.app')

@section('title', 'Available urgent work')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/urgent-requests.css') }}?v={{ filemtime(public_path('css/urgent-requests.css')) }}">
@endsection

@section('subnav')
    @include('partials.urgent-request-nav')
@endsection

@section('content')

<div class="wrapper">

    <header class="urgent-request-hero">
        <span class="urgent-request-hero-icon">@include('partials.ui-icon', ['name' => 'send'])</span>
        <div>
            <h1>Available urgent work</h1>
            <p>Active requests matching your item categories. The first seller to accept the buyer's price gets the job.</p>
        </div>
    </header>

    @if (! $seller->isAvailable)
        <div class="empty-state urgent-request-empty">
            @include('partials.empty-scene', ['scene' => 'megaphone'])
            <h2>Urgent work is turned off</h2>
            <p>Your normal items remain available. Turn on urgent requests from your profile when you are ready for urgent work.</p>
            <a href="{{ route('profile.edit') }}" class="btn btn-amber">Open availability settings</a>
        </div>
    @elseif ($urgentRequests->isEmpty())
        <div class="empty-state urgent-request-empty">
            @include('partials.empty-scene', ['scene' => 'megaphone'])
            <h2>No matching active requests</h2>
        </div>
    @else
        <div class="urgent-request-list seller-urgent-request-list">
            @foreach ($urgentRequests as $urgentRequest)
                <article class="urgent-request-card seller-urgent-request-card">
                    @include('partials.urgent-time-bar')
                    <div class="urgent-request-card-top">
                        <span class="urgent-request-status urgent-request-status-active">{{ $urgentRequest->effectiveStatus()->label() }}</span>
                        <span class="urgent-request-category">
                            @include('partials.category-icon', ['icon' => $urgentRequest->category->categoryIcon])
                            {{ $urgentRequest->category->categoryName }}
                        </span>
                        <time class="urgent-request-countdown" data-expires-at="{{ $urgentRequest->urgentReqExpiresAt->toIso8601String() }}">
                            {{ intdiv($urgentRequest->secondsRemaining(), 60) }}m {{ $urgentRequest->secondsRemaining() % 60 }}s left
                        </time>
                    </div>

                    <div class="seller-urgent-request-body">
                        <div>
                            <span class="eyebrow-label">Requested by {{ $urgentRequest->buyer->user->userName }}</span>
                            <h2>{{ $urgentRequest->urgentReqDesc ?: 'Urgent '.$urgentRequest->category->categoryName.' request' }}</h2>
                        </div>

                        <div class="seller-urgent-request-action">
                            @if ($urgentRequest->urgentReqCompensation !== null)
                                <span class="own-offer-label">Buyer pays</span>
                                <strong>RM{{ $urgentRequest->urgentReqCompensation }}</strong>
                                <button type="button" class="btn btn-amber" data-dialog="acceptRequestDialog{{ $urgentRequest->urgentReqID }}">
                                    Accept
                                </button>
                            @else
                                {{-- Only requests posted before prices became required. --}}
                                <span class="own-offer-label">No price set</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $urgentRequests])
    @endif

</div>

{{-- Accepting commits the seller to the job, so it asks once before creating the order. --}}
@foreach ($urgentRequests as $urgentRequest)
    @if ($urgentRequest->urgentReqCompensation !== null)
        <dialog id="acceptRequestDialog{{ $urgentRequest->urgentReqID }}" class="modal confirm-modal confirm-modal-amber"
                aria-labelledby="accept-request-title-{{ $urgentRequest->urgentReqID }}">
            <div class="modal-head confirm-modal-head">
                <span class="confirm-modal-symbol">@include('partials.ui-icon', ['name' => 'check'])</span>
                <div>
                    <span class="eyebrow-label">{{ $urgentRequest->category->categoryName }} request</span>
                    <h2 id="accept-request-title-{{ $urgentRequest->urgentReqID }}">Accept for RM{{ $urgentRequest->urgentReqCompensation }}?</h2>
                </div>
                <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
            </div>

            <div class="modal-body confirm-modal-body">
                <p>{{ $urgentRequest->buyer->user->userName }} pays you <strong>RM{{ $urgentRequest->urgentReqCompensation }}</strong> for this whole request.</p>
                <div class="confirm-modal-note">
                    @include('partials.ui-icon', ['name' => 'orders'])
                    <span>This creates an <strong>Accepted</strong> order straight away. Do the job after the buyer pays.</span>
                </div>

                <form method="POST" action="{{ route('urgent-requests.accept', $urgentRequest) }}" class="modal-actions" data-accept-request>
                    @csrf
                    <button type="button" class="btn btn-secondary" data-close>Not now</button>
                    <button type="submit" class="btn btn-primary">
                        @include('partials.ui-icon', ['name' => 'check']) Accept request
                    </button>
                </form>
            </div>
        </dialog>
    @endif
@endforeach

@endsection

@section('scripts')
    <script src="{{ asset('js/urgent-request-countdown.js') }}?v={{ filemtime(public_path('js/urgent-request-countdown.js')) }}"></script>
    <script src="{{ asset('js/modal.js') }}?v={{ filemtime(public_path('js/modal.js')) }}"></script>
    <script src="{{ asset('js/urgent-request-live.js') }}?v={{ filemtime(public_path('js/urgent-request-live.js')) }}"></script>
@endsection
