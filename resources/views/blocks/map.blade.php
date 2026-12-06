@php
    $embed = \Qowwa\PageBuilder\Blocks\Map::embedUrl($props);
    $height = in_array($props['height'] ?? '', ['short', 'medium', 'tall'], true) ? $props['height'] : 'medium';
@endphp
<div class="{{ $cls('map', 'pb-map pb-map--'.$height) }}"{!! $pb !!}>@if ($embed)<iframe src="{{ $embed }}" title="{{ ($props['place'] ?? '') !== '' && $props['place'] !== null ? $props['place'] : __('page-builder::blocks.map.title') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>@endif</div>
