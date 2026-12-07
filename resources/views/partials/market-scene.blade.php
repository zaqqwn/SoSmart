{{--
    The pasar malam at dusk, drawn in layers like a stage set: sky with the
    setting sun, campus blocks and coconut palms, a row of canopy stalls with
    their lamps, the ground, and string lights across the front.

    Used behind the landing page's hero and the Log in, Register and Verify
    pages. The page puts it inside an element with the class market-scene
    and the attribute data-scene (styles: market-scene.css). market-scene.js
    then moves each layer at its own speed (--speed) when the page scrolls,
    and a little sideways (--shift) with the mouse, so the scene has depth.

    Pictures only, hidden from screen readers.
--}}
<div class="scene" aria-hidden="true">

    <div class="scene-layer scene-sky" style="--speed: 0.55; --shift: 4">
        <span class="scene-sun"></span>
    </div>

    {{-- Far: campus blocks and coconut palms. --}}
    <svg class="scene-layer scene-far" style="--speed: 0.3; --shift: 8"
         viewBox="0 0 1440 320" preserveAspectRatio="xMidYMax slice">
        <g class="far-blocks">
            <rect x="40" y="200" width="120" height="120" rx="4"/>
            <rect x="150" y="166" width="72" height="154" rx="4"/>
            <rect x="300" y="214" width="160" height="106" rx="4"/>
            <rect x="604" y="180" width="110" height="140" rx="4"/>
            <rect x="700" y="140" width="40" height="180" rx="4"/>
            <rect x="900" y="206" width="150" height="114" rx="4"/>
            <rect x="1118" y="172" width="92" height="148" rx="4"/>
            <rect x="1262" y="210" width="170" height="110" rx="4"/>
        </g>
        <g class="far-windows">
            <rect x="166" y="190" width="10" height="12"/>
            <rect x="196" y="230" width="10" height="12"/>
            <rect x="630" y="204" width="10" height="12"/>
            <rect x="676" y="240" width="10" height="12"/>
            <rect x="1140" y="196" width="10" height="12"/>
            <rect x="1176" y="250" width="10" height="12"/>
        </g>
        <g class="far-palms">
            <path d="M262 320c4-60-8-118 6-170"/>
            <path d="M268 150c-30-16-62-8-84 22M268 150c34-20 66-12 88 14M268 150c-14-34-44-44-68-36M268 150c18-36 48-44 72-32M268 150c-2-30 4-52 14-64"/>
            <path d="M540 320c-6-50 6-96-4-138"/>
            <path d="M536 182c-26-12-52-4-70 20M536 182c28-16 56-8 74 12M536 182c-10-28-36-38-56-30M536 182c16-30 40-36 60-26"/>
            <path d="M1068 320c5-56-7-110 5-160"/>
            <path d="M1073 160c-30-16-62-8-84 22M1073 160c34-20 66-12 88 14M1073 160c-14-34-44-44-68-36M1073 160c18-36 48-44 72-32"/>
        </g>
    </svg>

    {{-- Middle: the row of canopy stalls, each with its own lamp. --}}
    <svg class="scene-layer scene-mid" style="--speed: 0.16; --shift: 14"
         viewBox="0 0 1440 320" preserveAspectRatio="xMidYMax slice">
        <g class="mid-tents">
            <path d="M10 320V262H2L85 212L168 262H160V320Z"/>
            <path d="M190 320V262H182L285 200L388 262H380V320Z"/>
            <path d="M410 320V262H402L480 218L558 262H550V320Z"/>
            <path d="M580 320V262H572L680 196L788 262H780V320Z"/>
            <path d="M810 320V262H802L890 210L978 262H970V320Z"/>
            <path d="M1000 320V262H992L1095 204L1198 262H1190V320Z"/>
            <path d="M1220 320V262H1212L1295 214L1378 262H1370V320Z"/>
            <path d="M1395 320V262H1387L1455 206L1523 262H1515V320Z"/>
        </g>
        <g class="mid-roofs">
            <path d="M2 262L85 212L168 262Z"/>
            <path d="M182 262L285 200L388 262Z"/>
            <path d="M402 262L480 218L558 262Z"/>
            <path d="M572 262L680 196L788 262Z"/>
            <path d="M802 262L890 210L978 262Z"/>
            <path d="M992 262L1095 204L1198 262Z"/>
            <path d="M1212 262L1295 214L1378 262Z"/>
            <path d="M1387 262L1455 206L1523 262Z"/>
        </g>
        <g class="mid-lamps">
            @foreach ([85, 285, 480, 680, 890, 1095, 1295] as $x)
                <circle class="lamp-glow" cx="{{ $x }}" cy="278" r="18" style="--n: {{ $loop->index }}"/>
                <circle class="lamp-bulb" cx="{{ $x }}" cy="278" r="4.5"/>
            @endforeach
        </g>
    </svg>

    {{-- The ground the stalls stand on. --}}
    <div class="scene-layer scene-ground" style="--speed: 0; --shift: 0"></div>

    {{-- Front: string lights across the top, closest to the visitor. --}}
    <svg class="scene-layer scene-lights" style="--speed: -0.35; --shift: 26"
         viewBox="0 0 1440 160" preserveAspectRatio="xMidYMin slice">
        <path class="lights-wire" d="M-20 18Q360 132 720 40Q1080 132 1460 18"/>
        {{-- Points along the wire's curve; each bulb hangs 8px below it. --}}
        @foreach ([[86, 46], [206, 68], [325, 79], [444, 80], [561, 71], [670, 52], [770, 52], [879, 71], [996, 80], [1115, 79], [1234, 68], [1354, 46]] as [$x, $y])
            <circle class="lamp-glow" cx="{{ $x }}" cy="{{ $y + 8 }}" r="13" style="--n: {{ $loop->index }}"/>
            <circle class="lamp-bulb" cx="{{ $x }}" cy="{{ $y + 8 }}" r="5"/>
        @endforeach
    </svg>

</div>
