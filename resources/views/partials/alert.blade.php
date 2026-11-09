{{--
    One message box, used for flash messages after a redirect and for notices
    printed inside a page.

    Expects:
        $type       - 'success', 'danger' or 'warning'
        $message    - the sentence to show; Blade escapes it
        $title      - optional bold first line
        $flash      - optional; true for a one-off session message, which
                      adds a close button and a screen reader announcement
        $extraClass - optional spacing class for one screen

    Each colour has one job: green = it worked, red = it did not work and the
    text says what to do now, amber = something is waiting for you. The icon
    shape (tick, cross, triangle) and the title repeat that meaning, so colour
    is never the only signal.
--}}
@php
    $title = $title ?? null;
    $flash = $flash ?? false;
    $icon = ['success' => 'check', 'danger' => 'circle-x', 'warning' => 'warning'][$type];
    $classes = 'alert alert-'.$type
        .($flash ? ' flash-message' : '')
        .(isset($extraClass) ? ' '.$extraClass : '');
@endphp
<div class="{{ $classes }}"
     @if ($flash) role="{{ $type === 'success' ? 'status' : 'alert' }}" @endif>
    <span class="alert-icon">@include('partials.ui-icon', ['name' => $icon])</span>

    <div class="alert-body">
        @if ($title)
            <p class="alert-title">{{ $title }}</p>
        @endif
        <p class="alert-text">{{ $message }}</p>
    </div>

    {{-- Printed hidden: alerts.js reveals it, so without JavaScript there is
         never a close button that does nothing. --}}
    @if ($flash)
        <button type="button" class="alert-close" data-alert-close hidden aria-label="Close this message">
            @include('partials.ui-icon', ['name' => 'x'])
        </button>
    @endif
</div>
