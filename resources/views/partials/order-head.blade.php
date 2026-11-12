{{--
    The top of an order page, shared by the buyer's and the seller's copy.

    Expects:
        $order  - with listing.category / urgent request.category and payment loaded
        $viewer - 'buyer' or 'seller'

    Reads like the mock-up: one big word that says where the order is right
    now ("Pay Danish", "Check the receipt", "On its way"), a five-segment
    progress bar, then the picture row of what was ordered. The word is
    written for whoever is looking, so the same order says "Pay Danish" to
    the buyer and "Waiting for payment" to the seller.
--}}
@php
    $buyerName  = $order->buyer->user->name;
    $sellerName = $order->seller->user->name;
    $first      = fn (string $name) => \Illuminate\Support\Str::before(trim($name), ' ');
    $payment    = $order->payment;

    // The lifecycle as a list, so the bar knows how far along the order is.
    $stages  = ['pending', 'accepted', 'in_progress', 'delivered', 'completed'];
    $reached = array_search($order->status, $stages, true);

    if ($viewer === 'buyer') {
        $word = match (true) {
            $order->status === 'pending'     => 'Waiting for '.$first($sellerName),
            $order->status === 'accepted' && $payment?->isPending()  => 'Receipt sent',
            $order->status === 'accepted' && $payment?->isRejected() => 'Upload a new receipt',
            $order->status === 'accepted'    => 'Pay '.$first($sellerName),
            $order->status === 'in_progress' => 'In progress',
            $order->status === 'delivered'   => 'Delivered to you',
            $order->status === 'completed'   => 'Completed',
            default                          => 'Cancelled',
        };
    } else {
        $word = match (true) {
            $order->status === 'pending'     => 'New order',
            $order->status === 'accepted' && $payment?->isPending()  => 'Check the receipt',
            $order->status === 'accepted'    => 'Waiting for payment',
            $order->status === 'in_progress' => 'Do the job',
            $order->status === 'delivered'   => 'Delivered',
            $order->status === 'completed'   => 'Completed',
            default                          => 'Cancelled',
        };
    }

    $stageLabel = match ($order->status) {
        'pending'     => 'Placed',
        'accepted'    => 'Accepted',
        'in_progress' => 'Paid, in progress',
        'delivered'   => 'Delivered',
        'completed'   => 'Completed',
        default       => 'Cancelled',
    };

    $sourceCategory = $order->listing?->category ?? $order->urgentRequest?->category;
    $yours = $viewer === 'buyer' ? $order->needsBuyerAction() : $order->needsSellerAction();
@endphp

<header class="order-top @if ($yours) is-yours @endif @if ($order->status === 'cancelled') is-cancelled @endif">
    <p class="order-top-id">Order #{{ $order->id }}</p>
    <h1 class="order-word">{{ $word }}</h1>

    @if ($order->status === 'cancelled')
        <p class="order-stage">Cancelled before payment was verified.</p>
    @else
        {{-- Completed is the end of the line, so every segment is solid; there
             is no "current step" left to outline. --}}
        <div class="order-steps" aria-hidden="true">
            @foreach ($stages as $index => $stage)
                <i class="@if ($index < $reached || $order->status === 'completed') done @elseif ($index === $reached) now @endif"></i>
            @endforeach
        </div>
        <p class="order-stage">Step {{ $reached + 1 }} of 5 &middot; {{ $stageLabel }}</p>
    @endif

    <div class="order-item">
        <div class="order-thumb @if (! $order->listing?->image_path) order-thumb-fallback order-thumb-{{ $sourceCategory?->type ?? 'service' }} @endif">
            @if ($order->listing?->image_path)
                <img src="{{ asset('storage/'.$order->listing->image_path) }}" alt="{{ $order->sourceLabel() }}">
            @else
                @include('partials.category-icon', ['icon' => $sourceCategory?->icon])
            @endif
        </div>
        <div class="order-item-text">
            <strong>{{ $order->sourceLabel() }}</strong>
            <span>
                @if ($order->selected_option){{ $order->selected_option }} &middot; @endif
                @if ($order->quantity > 1){{ $order->quantity }} &times; RM{{ $order->agreed_price }} &middot; @endif
                {{ $viewer === 'buyer' ? $sellerName : $buyerName }}
            </span>
        </div>
        <strong class="order-item-total">{{ $order->displayTotal() }}</strong>
    </div>
</header>
