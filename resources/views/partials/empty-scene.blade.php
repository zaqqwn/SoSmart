{{--
    A small drawing at the top of an empty page, from the same pasar malam as
    the landing page, so an empty screen still looks like the market.

    Expects: $scene - which drawing:
        'bag'       My orders: an empty plastic takeaway bag
        'stall'     My listings: your stall, its hooks still empty
        'bell'      Incoming orders: your stall, with a bell on the counter
        'tag'       No search results: a blank price tag, "RM ?"
        'megaphone' Urgent requests: the megaphone lying down, asleep

    Each has one slow movement (components.css, EMPTY SCENES), off for
    prefers-reduced-motion. Pictures only: the heading under it says what is
    going on, so it is hidden from screen readers.
--}}
<svg class="empty-scene empty-scene-{{ $scene }}" viewBox="0 0 240 160" aria-hidden="true" focusable="false">

    {{-- Every scene stands on the same soft shadow. --}}
    <ellipse class="es-shadow" cx="120" cy="150" rx="84" ry="6"/>

    @switch($scene)

        @case('bag')
            {{-- A plastic takeaway bag with two "ears", sitting empty on the
                 ground and stirring a little, as if in a breeze. --}}
            <g class="es-flutter" style="transform-origin: 120px 146px">
                <path class="es-bag" d="M80 62V34q0-10 10-10h6q8 0 8 10v16q16 10 32 0V34q0-10 8-10h6q10 0 10 10v28l-6 76q-34 9-68 0z"/>
                <rect class="es-ear-hole" x="87" y="32" width="10" height="16" rx="5"/>
                <rect class="es-ear-hole" x="143" y="32" width="10" height="16" rx="5"/>
                <path class="es-fold" d="M97 78l3 52M143 78l-3 52"/>
                {{-- A blank price tag tied to one ear. --}}
                <path class="es-line" d="M156 42l12 10"/>
                <rect class="es-tag" x="161" y="49" width="22" height="15" rx="3" transform="rotate(14 172 56)"/>
            </g>
            @break

        @case('stall')
        @case('bell')
            {{-- Valance scallops first, so the canopy covers their tops. --}}
            <g class="es-valance">
                @foreach ([46, 66, 86, 106, 126, 146, 166, 186] as $x)
                    <circle cx="{{ $x + 4 }}" cy="44" r="10" class="{{ $loop->even ? 'es-peach' : 'es-lilac' }}"/>
                @endforeach
            </g>
            <path class="es-canopy" d="M36 46L58 16h124l22 30z"/>
            <path class="es-canopy-stripe" d="M84 16h18l-6 30H74zM138 16h18l10 30h-22z"/>
            <rect class="es-wall" x="54" y="50" width="132" height="54"/>
            <rect class="es-post" x="46" y="44" width="8" height="104" rx="2"/>
            <rect class="es-post" x="186" y="44" width="8" height="104" rx="2"/>

            @if ($scene === 'stall')
                {{-- The string with three empty hooks: nothing hung up yet. --}}
                <path class="es-line" d="M54 66h132"/>
                @foreach ([86, 120, 154] as $x)
                    <path class="es-hook" d="M{{ $x }} 66v6c0 5 6 5 6 0"/>
                @endforeach
            @endif

            {{-- The lamp, hanging from the canopy. --}}
            <g class="es-lamp" style="transform-origin: 120px 46px">
                <path class="es-line" d="M120 46v8"/>
                <circle class="es-glow" cx="120" cy="59" r="11"/>
                <circle class="es-bulb" cx="120" cy="59" r="5"/>
            </g>

            {{-- The counter: a peach top, then the purple cloth. --}}
            <rect class="es-counter-top" x="40" y="104" width="160" height="8" rx="2"/>
            <rect class="es-cloth" x="44" y="112" width="152" height="34"/>
            <path class="es-cloth-fold" d="M82 112v34M120 112v34M158 112v34"/>

            @if ($scene === 'bell')
                {{-- A service bell, waiting to be rung. --}}
                <g class="es-ring" style="transform-origin: 120px 104px">
                    <path class="es-bell" d="M104 102a16 15 0 0 1 32 0z"/>
                    <rect class="es-bell-base" x="100" y="101" width="40" height="4" rx="2"/>
                    <circle class="es-bell-base" cx="120" cy="85" r="2.5"/>
                </g>
                <path class="es-ding" d="M92 84q-6 6 0 12M148 84q6 6 0 12"/>
            @endif
            @break

        @case('tag')
            <path class="es-line" d="M40 14h160"/>
            <g class="es-swing" style="transform-origin: 120px 14px">
                <path class="es-line" d="M120 14v22"/>
                <rect class="es-card" x="82" y="34" width="76" height="96" rx="12"/>
                <circle class="es-hole" cx="120" cy="45" r="4"/>
                {{-- Where a title would be: nothing yet. --}}
                <rect class="es-blank" x="96" y="60" width="48" height="7" rx="3.5"/>
                <rect class="es-blank" x="96" y="73" width="32" height="7" rx="3.5"/>
                <rect class="es-price" x="94" y="96" width="52" height="22" rx="5" transform="rotate(-4 120 107)"/>
                <text class="es-price-text" x="120" y="113" text-anchor="middle" transform="rotate(-4 120 107)">RM ?</text>
            </g>
            @break

        @case('megaphone')
            {{-- Lying on its side, asleep: nobody is calling right now. --}}
            <g transform="rotate(-8 120 112)">
                <path class="es-megaphone" d="M62 96h22l50-26v76l-50-26H62a6 6 0 0 1-6-6v-12a6 6 0 0 1 6-6z"/>
                <rect class="es-megaphone-grip" x="70" y="120" width="12" height="22" rx="4"/>
            </g>
            <text class="es-z" x="150" y="78">z</text>
            <text class="es-z es-z-2" x="166" y="58">z</text>
            <text class="es-z es-z-3" x="184" y="36">z</text>
            @break

    @endswitch
</svg>
