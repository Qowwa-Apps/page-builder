@php($url = \Qowwa\PageBuilder\Support\Media::url($props['src'] ?? null))
@if ($url)
<figure class="{{ $cls('image', 'pb-image '.($props['css_class'] ?? '')) }}"{!! $pb !!}><img src="{{ $url }}" alt="{{ $props['alt'] ?? '' }}" loading="lazy">@if (! empty($props['caption']))<figcaption>{{ $props['caption'] }}</figcaption>@endif</figure>
@else
<figure class="pb-image pb-image--empty"{!! $pb !!}></figure>
@endif
