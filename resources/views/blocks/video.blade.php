@php
    $embed = \Qowwa\PageBuilder\Blocks\Video::embedUrl((string) ($props['url'] ?? ''));
    $ratio = in_array($props['ratio'] ?? '', ['16/9', '4/3', '1/1', '9/16'], true) ? $props['ratio'] : '16/9';
@endphp
<div class="{{ $cls('video', 'pb-video') }}" style="aspect-ratio: {{ $ratio }}"{!! $pb !!}>@if ($embed)<iframe src="{{ $embed }}" title="Video" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>@endif</div>
