@php($embed = \Qowwa\PageBuilder\Blocks\Video::embedUrl((string) ($props['url'] ?? '')))
<div class="{{ $cls('video', 'pb-video '.\Qowwa\PageBuilder\Blocks\Video::sizeClasses($props)) }}"{!! $pb !!}>@if ($embed)<iframe src="{{ $embed }}" title="Video" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>@endif</div>
