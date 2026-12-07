<img
    class="{{ $class ?? 'brand-logo-image' }}"
    {{-- A 162px copy (3x the largest size shown) of sosmart-logo.png, which stays as the 1254px source. --}}
    src="{{ asset('images/sosmart-logo-small.png') }}?v={{ filemtime(public_path('images/sosmart-logo-small.png')) }}"
    alt=""
    aria-hidden="true"
>
