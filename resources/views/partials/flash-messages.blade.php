{{--
    The one-off message a controller leaves after a redirect.

        ->with('status', '...')   good news: order placed, listing saved
        ->with('problem', '...')  the action did not happen, and why

    Form validation errors are not printed here; they stay beside their field.
    Used by the signed-in, admin and login layouts so every screen reports a
    result the same way.
--}}
@if (session('status'))
    @include('partials.alert', [
        'type' => 'success',
        'title' => 'Done',
        'message' => session('status'),
        'flash' => true,
    ])
@endif

@if (session('problem'))
    @include('partials.alert', [
        'type' => 'danger',
        'title' => 'Couldn’t do that',
        'message' => session('problem'),
        'flash' => true,
    ])
@endif
