{{-- Read-only review summary shared by the buyer and seller order pages. --}}
<section class="order-review-card @if ($review->isRemovedByAdmin()) review-removed @endif" aria-label="{{ $heading }}">
    <div class="order-review-heading">
        <span class="order-review-icon">@include('partials.ui-icon', ['name' => 'star'])</span>
        <div>
            <span class="eyebrow-label">Completed order feedback</span>
            <h2>{{ $heading }}</h2>
        </div>
    </div>

    @if ($review->isRemovedByAdmin())
        <p class="review-copy">This review was removed by an administrator for marketplace moderation.</p>
        <time datetime="{{ $review->reviewDate?->toIso8601String() }}">
            Originally submitted {{ $review->reviewDate?->format('j M Y, g:ia') }}
        </time>
    @else
    <p class="review-stars" aria-label="{{ $review->reviewRating }} out of 5 stars">
        <span aria-hidden="true">{{ $review->stars() }}</span>
        <strong>{{ $review->reviewRating }}/5</strong>
    </p>

    <p class="review-copy">{{ $review->reviewDesc ?: 'No written comment was added.' }}</p>
    <time datetime="{{ $review->reviewDate?->toIso8601String() }}">
        Submitted {{ $review->reviewDate?->format('j M Y, g:ia') }}
    </time>
    @endif
</section>
