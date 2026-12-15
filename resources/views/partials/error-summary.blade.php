{{--
    "2 things need fixing" at the top of a long form after a failed submit.

    Expects:
        $fields - the error keys THIS form owns, in the order they appear on
                  the page. 'options.*' matches every numbered option row.

    The list is per form, not per page: the profile page has three forms, and
    a password mistake must not appear in the summary of the details form.

    Each link points at the field's id (dots become underscores, so
    options.0.optionName links to #options_0_optionName). form-errors.js scrolls the
    field into view and focuses it; without JavaScript the link still jumps.
--}}
@php
    $summary = [];

    foreach ($fields as $field) {
        if (str_contains($field, '*')) {
            foreach ($errors->get($field) as $key => $messages) {
                $summary[$key] = $messages[0];
            }
        } elseif ($errors->has($field)) {
            $summary[$field] = $errors->first($field);
        }
    }
@endphp

@if ($summary !== [])
    <div class="alert alert-danger error-summary" tabindex="-1" data-error-summary>
        <span class="alert-icon">@include('partials.ui-icon', ['name' => 'circle-x'])</span>

        <div class="alert-body">
            <p class="alert-title">
                {{ count($summary) === 1 ? '1 thing needs fixing' : count($summary).' things need fixing' }}
            </p>
            <ul class="error-summary-list">
                @foreach ($summary as $key => $message)
                    <li><a href="#{{ str_replace('.', '_', $key) }}">{{ $message }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
