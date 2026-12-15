{{--
    The top of an order page, shared by the buyer's and the seller's copy.

    Expects:
        $order  - with item.category / urgent request.category and payment loaded
        $viewer - 'buyer' or 'seller'

    Reads like the mock-up: one big word that says where the order is right
    now ("Pay Danish", "Check the receipt", "On its way"), a string of
    five lights (partials/order-lights), then the picture row of what was ordered. The word is
    written for whoever is looking, so the same order says "Pay Danish" to
    the buyer and "Waiting for payment" to the seller.
--}}
@php
    // Order::step() decides where the order is; lang/en/order-steps.php
    // holds what each viewer reads about it.
    $buyerName  = $order->buyer->user->userName;
    $sellerName = $order->seller->user->userName;
    $step       = $order->step();
    $words      = $order->stepWords($viewer);
    $yours      = $words['yours'];

    $sourceCategory = $order->item?->category ?? $order->urgentRequest?->category;
@endphp

<header class="order-top @if ($yours) is-yours @endif @if ($step === \App\Enums\OrderStep::Cancelled) is-cancelled @endif">
    <p class="order-top-id">Order #{{ $order->orderID }}</p>
    <h1 class="order-word">{{ $words['word'] }}</h1>

    {{-- The string of lights (partials/order-lights): lit up to where the
         order is, all lit when it is done, dark when it was cancelled. The
         line under it says the same in words, for screen readers too. --}}
    @include('partials.order-lights', ['order' => $order, 'yours' => $yours])

    @if ($step->light() === null)
        <p class="order-stage">Cancelled before payment was verified.</p>
    @else
        <p class="order-stage">Step {{ $step->light() }} of 5 &middot; {{ $step->lightLabel() }}</p>
    @endif

    <div class="order-item">
        <div class="order-thumb @if (! $order->item?->itemImage) order-thumb-fallback cat-{{ $sourceCategory?->categoryIcon }} @endif">
            @if ($order->item?->itemImage)
                <img src="{{ asset('storage/'.$order->item->itemImage) }}" alt="{{ $order->sourceLabel() }}">
            @else
                @include('partials.category-icon', ['icon' => $sourceCategory?->categoryIcon])
            @endif
        </div>
        <div class="order-item-text">
            <strong>{{ $order->sourceLabel() }}</strong>
            <span>
                @if ($order->selectedOption){{ $order->selectedOption }} &middot; @endif
                @if ($order->orderQuantity > 1){{ $order->orderQuantity }} &times; RM{{ $order->agreedPrice }} &middot; @endif
                {{ $viewer === 'buyer' ? $sellerName : $buyerName }}
            </span>
        </div>
        <strong class="order-item-total">{{ $order->displayTotal() }}</strong>
    </div>
</header>
