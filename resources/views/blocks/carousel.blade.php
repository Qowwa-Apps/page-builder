@php
    $urls = collect(array_values((array) ($props['images'] ?? [])))
        ->map(fn ($p) => \Qowwa\PageBuilder\Support\Media::url($p))->filter()->values();
@endphp
@if ($urls->isEmpty())
<div class="pb-carousel pb-carousel--empty"{!! $pb !!}></div>
@else
<div class="{{ $cls('carousel', 'pb-carousel '.\Qowwa\PageBuilder\Support\Palette::accentClass($props['color'] ?? null)) }}" role="group" aria-roledescription="carousel"@if (! empty($props['autoplay'])) data-autoplay @endif{!! $pb !!}>
<div class="pb-carousel__track" tabindex="0">@foreach ($urls as $i => $url)<figure class="pb-carousel__slide" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $urls->count() }}"><img src="{{ $url }}" alt="" loading="lazy"></figure>@endforeach</div>
@if ($urls->count() > 1)
@if (! empty($props['arrows']))<button type="button" class="pb-carousel__prev" aria-label="{{ __('page-builder::blocks.carousel.previous_picture') }}">&#8249;</button><button type="button" class="pb-carousel__next" aria-label="{{ __('page-builder::blocks.carousel.next_picture') }}">&#8250;</button>@endif
@if (! empty($props['dots']))<div class="pb-carousel__dots">@foreach ($urls as $i => $url)<button type="button" class="pb-carousel__dot" aria-label="{{ __('page-builder::blocks.carousel.picture_n', ['n' => $i + 1]) }}"@if ($i === 0) aria-current="true"@endif></button>@endforeach</div>@endif
@endif
</div>
@endif
