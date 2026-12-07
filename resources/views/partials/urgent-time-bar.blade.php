{{--
    A thin bar along the top of a live urgent request card that drains as
    its five minutes run out. Pure CSS (urgent-requests.css, TIME BAR): it
    starts at the share of time left now (--start, a percentage) and shrinks
    to nothing over the seconds left (--left), so it needs no JavaScript.

    Expects: $urgentRequest - an active request
--}}
@php($secondsLeft = $urgentRequest->secondsRemaining())
<span class="time-bar" aria-hidden="true"
      style="--start: {{ min(100, round($secondsLeft / 3, 2)) }}; --left: {{ $secondsLeft }}s"></span>
