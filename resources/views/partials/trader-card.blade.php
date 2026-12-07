{{--
    The top of the profile page: a campus trader card, like the permit a
    pasar malam trader wears on a lanyard. A purple laminated card with the
    stall's awning along its top, the student's name and IDs, and for a
    seller what their stall is doing now. Their DuitNow QR is clipped to the
    side with a paper clip; with no QR yet, an empty slot points to the
    upload field below.

    Expects: $user, $student, $seller (may be null),
             $liveListings, $rating (may be null), $reviewCount

    The name updates as it is edited in the form below (trader-card.js).
    Styles and motion: profile.css, TRADER CARD.
--}}
@php
    // "Aina Sofea" -> "AS" for the photo spot.
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<section class="trader" aria-label="Your trader card">

    {{-- The lanyard and its metal clip, holding the card. --}}
    <span class="trader-lanyard" aria-hidden="true"></span>

    <article @class(['trader-card', 'is-seller' => $seller !== null])>
        <span class="trader-awning" aria-hidden="true"></span>

        <div class="trader-body">
            <span class="trader-photo" aria-hidden="true" data-trader-initials>{{ $initials }}</span>

            <div class="trader-who">
                <p class="trader-kind">{{ $seller ? 'Campus trader' : 'Campus buyer' }}</p>
                <p class="trader-name" data-trader-name>{{ $user->name }}</p>
                <p class="trader-id">{{ $student->matric_no }}</p>
                <p class="trader-id">{{ $user->email }}</p>
            </div>
        </div>

        @if ($seller)
            <dl class="trader-stats">
                <div>
                    <dt>Live listings</dt>
                    <dd>{{ $liveListings }}</dd>
                </div>
                <div>
                    <dt>Rating</dt>
                    <dd>
                        @if ($rating !== null)
                            &#9733; {{ number_format($rating, 1) }}
                            <small>({{ $reviewCount }})</small>
                        @else
                            <small>No reviews yet</small>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Urgent requests</dt>
                    <dd>{{ $seller->is_available ? 'On' : 'Off' }}</dd>
                </div>
            </dl>
        @else
            <p class="trader-note">Upload your DuitNow QR below to open your own stall.</p>
        @endif

        {{-- The laminate catching the light, once. --}}
        <span class="trader-shine" aria-hidden="true"></span>
    </article>

    @if ($seller?->qr_code_path)
        <figure class="trader-qr">
            <span class="trader-clip" aria-hidden="true"></span>
            <img src="{{ asset('storage/'.$seller->qr_code_path) }}" alt="Your DuitNow QR code">
            <figcaption>DuitNow QR</figcaption>
        </figure>
    @else
        <a href="#qr_code" class="trader-qr is-empty">
            <span class="trader-clip" aria-hidden="true"></span>
            <span>Your DuitNow QR goes here</span>
        </a>
    @endif

</section>
