@php
    $url = \Qowwa\PageBuilder\Support\Media::url($props['src'] ?? null);
    $maxWidth = (int) ($props['w'] ?? 0);
@endphp
@if ($url)
<figure class="{{ $cls('image', 'pb-image '.\Qowwa\PageBuilder\Blocks\Image::sizeClasses($props).' '.($props['css_class'] ?? '')) }}"@if ($maxWidth > 0) style="--pb-media-max: {{ $maxWidth }}px"@endif{!! $pb !!}><img src="{{ $url }}" alt="{{ $props['alt'] ?? '' }}"@if ($maxWidth > 0 && (int) ($props['h'] ?? 0) > 0) width="{{ $maxWidth }}" height="{{ (int) $props['h'] }}"@endif loading="lazy">@if (! empty($props['caption']))<figcaption>{{ $props['caption'] }}</figcaption>@endif</figure>
@else
<figure class="pb-image pb-image--empty"{!! $pb !!}></figure>
@endif
