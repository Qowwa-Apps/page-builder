@php
    $style = in_array($props['style'] ?? '', ['bullets', 'numbers', 'checks'], true) ? $props['style'] : 'bullets';
    $tag = $style === 'numbers' ? 'ol' : 'ul';
    $items = array_values(array_filter(array_map(fn ($i) => is_array($i) ? ($i['text'] ?? '') : (string) $i, (array) ($props['items'] ?? []))));
@endphp
<{{ $tag }} class="{{ $cls('list', 'pb-list pb-list--'.$style.($style === 'checks' ? ' '.\Qowwa\PageBuilder\Support\Palette::accentClass($props['color'] ?? null) : '')) }}"{!! $pb !!}>@foreach ($items as $item)<li>{{ $item }}</li>@endforeach</{{ $tag }}>
