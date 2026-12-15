{{--
    An admin action that is held back by a rule, shown in place of its button.
    Like a stall's hanging "back soon" tag: the action exists, it just waits.

    $action    the button it replaces, e.g. "Suspend account"
    $reason    the model's block reason (the same sentence the POST would refuse with)
    $link      optional: where the admin can see what is blocking it
    $linkText  optional: words for that link
--}}
<div class="admin-hold-tag" role="note" aria-label="{{ $action }} is on hold">
    <span class="admin-hold-tag-head">
        @include('partials.ui-icon', ['name' => 'clock'])
        <span><strong>{{ $action }}</strong> on hold</span>
    </span>
    <p>{{ $reason }}</p>
    @isset($link)
        <a href="{{ $link }}">{{ $linkText ?? 'See orders' }} &rarr;</a>
    @endisset
</div>
