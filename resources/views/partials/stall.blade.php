{{--
    The market stall from the logo: an awning, a purple board, and the newest
    real items hanging on it as price tags. Landing page only (Log in and
    Register lost theirs on 1 December 2026). Styles: public/css/stall.css.

    The tags are for looking at, not clicking: choosing an item from the
    stall would be a use case of its own. A visitor registers, then browses.

    Expects:
      $tags     - from App\Services\Stall::snapshot(), category and
                  options_count already loaded
      $footnote - optional line under the tags (plain text)
      $depth    - optional; true draws the full pasar malam stall (stall-scene)
                  as a real CSS 3D box: a sloping roof, four posts, a lamp,
                  tags on strings on the back wall, and a counter whose cloth
                  reads Newest items. Used where the stall stands in the
                  pasar malam scene on the landing page.
--}}
@if (! empty($depth))
    {{-- The camera: holds the stall's perspective (stall.css). --}}
    <div class="stall-view">
@endif
<div @class(['stall', 'stall-scene' => ! empty($depth)])>
    <div class="stall-awning" aria-hidden="true"></div>

    @if (! empty($depth))
        {{-- The lamp hangs from under the roof, in front of the back wall. --}}
        <span class="stall-lamp" aria-hidden="true"></span>
    @endif

    <div class="stall-board">
        <h2>Newest items</h2>

        @if ($tags->isEmpty())
            <p class="stall-empty">The stall is empty. Register and be the first seller.</p>
        @else
            <ul class="tag-list">
                @foreach ($tags as $item)
                    {{-- --i staggers the drop-in. A card, not a link (see above). --}}
                    <li class="tag cat-{{ $item->category->categoryIcon }}" style="--i: {{ $loop->index }}">
                        <div class="tag-card">
                            <span class="tag-icon" aria-hidden="true">
                                @include('partials.category-icon', ['icon' => $item->category->categoryIcon])
                            </span>
                            <span class="tag-title">{{ $item->itemTitle }}</span>
                            <span class="tag-category">{{ $item->category->categoryName }}</span>
                            <span class="tag-price">
                                <strong>{{ $item->hasOptions() ? 'From ' : '' }}RM{{ $item->itemPrice }}</strong>
                                @if ($item->itemPriceUnit)
                                    <span>{{ $item->itemPriceUnit }}</span>
                                @endif
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if (! empty($footnote))
            <p class="stall-footnote">{{ $footnote }}</p>
        @endif
    </div>

    @if (! empty($depth))
        {{-- The stall's frame, in front of the back wall. The counter's cloth
             repeats the heading as paint; the real <h2> above is what screen
             readers get. --}}
        <span class="stall-post is-left" aria-hidden="true"></span>
        <span class="stall-post is-right" aria-hidden="true"></span>
        <span class="stall-post is-left is-front" aria-hidden="true"></span>
        <span class="stall-post is-right is-front" aria-hidden="true"></span>
        <span class="stall-counter" aria-hidden="true">Newest items</span>
    @endif
</div>
@if (! empty($depth))
    </div>
@endif
