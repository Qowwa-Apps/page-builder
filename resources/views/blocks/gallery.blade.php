@php
    $cols = ['c2' => 2, 'c3' => 3, 'c4' => 4][$props['columns'] ?? 'c3'] ?? 3;
    $urls = array_filter(array_map(fn ($p) => \Qowwa\PageBuilder\Support\Media::url($p), array_values((array) ($props['images'] ?? []))));
@endphp
<div class="{{ $cls('gallery', 'pb-gallery') }}" style="--pb-gallery-cols: {{ $cols }}"{!! $pb !!}>@foreach ($urls as $url)<img src="{{ $url }}" alt="" loading="lazy">@endforeach</div>
