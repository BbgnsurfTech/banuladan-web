@props(['number'])
<a class="link inline-flex min-h-11 items-center" href="tel:+{{ App\Support\Phone::dial($number) }}"><bdi dir="ltr">{{ App\Support\Phone::show($number) }}</bdi></a>
