{{--
    Where an order has got to, drawn as a string of pasar malam lights: five
    bulbs on a sagging wire, one per stage. Every stage the order has reached
    is lit, the current one glows and breathes, and a completed order lights
    the whole string. A cancelled order's string is dark. The same lights hang
    across the landing page, so the inside of the app looks like the stall.

    Expects:
        $order - with payment loaded
        $mini  - optional; true draws the small row version (no labels)
        $yours - optional; true when it is the reader's move, so the current
                 bulb glows peach, the app's "your move" colour

    Decoration only (aria-hidden): the order pages print "Step 2 of 5 ·
    Accepted" as text, and order rows have their status badge. Styles live in
    orders.css (ORDER LIGHTS), which both order families load.

    Times: only three stages have one in the database (orderDate,
    payments.paymentVerifiedAt, orderDeliveredAt). Accepted and Done have none, so
    their bulbs show none rather than an invented time.
--}}
@php
    $mini  = $mini ?? false;
    $yours = $yours ?? false;

    $stages = [
        'pending'     => ['Placed',    $order->orderDate],
        'accepted'    => ['Accepted',  null],
        'in_progress' => ['Paid',      $order->payment?->paymentVerifiedAt],
        'delivered'   => ['Delivered', $order->orderDeliveredAt],
        'completed'   => ['Done',      null],
    ];

    // Which light the order has reached comes from Order::step(); this
    // partial only owns the bulb labels and times.
    $step      = $order->step();
    $cancelled = $step === \App\Enums\OrderStep::Cancelled;
    $complete  = $step === \App\Enums\OrderStep::Completed;
    $reached   = $cancelled ? -1 : $step->light() - 1;

    // Today shows the time; any other day shows the date.
    $when = fn ($time) => $time->isToday() ? $time->format('g:ia') : $time->format('j M');
@endphp

<div @class([
        'order-lights',
        'order-lights-mini' => $mini,
        'is-complete'       => $complete,
        'is-cancelled'      => $cancelled,
        'is-yours'          => $yours,
     ]) aria-hidden="true">

    @unless ($mini)
        {{-- The wire dips between bulbs. Its five high points are the bulb
             centres (10%, 30% ... 90%); it stretches to any width. --}}
        <svg class="order-lights-wire" viewBox="0 0 500 40" preserveAspectRatio="none">
            <path d="M0 8Q25 18 50 8Q100 30 150 8Q200 30 250 8Q300 30 350 8Q400 30 450 8Q475 18 500 8"/>
        </svg>
    @endunless

    <ol>
        @foreach ($stages as $key => [$label, $time])
            @php($index = $loop->index)
            <li @class([
                    'bulb',
                    'is-on'  => $index < $reached || ($index === $reached && $complete),
                    'is-now' => $index === $reached && ! $complete,
                ]) style="--n: {{ $index }}">
                <span class="bulb-glass"></span>
                @unless ($mini)
                    <span class="bulb-label">{{ $label }}</span>
                    @if ($time && $index <= $reached)
                        <time class="bulb-time" datetime="{{ $time->toIso8601String() }}">{{ $when($time) }}</time>
                    @endif
                @endunless
            </li>
        @endforeach
    </ol>
</div>
