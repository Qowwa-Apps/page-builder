@php
    $variant = $props['variant'] ?? 'primary';
    // Site-mapped classes replace ours entirely; otherwise fall back to the package button.
    $mapped = trim($cls('button.'.$variant).' '.$cls('button'));
    $classes = ($mapped !== '' ? $mapped : 'pb-button pb-button--'.$variant).' '.($props['css_class'] ?? '');
@endphp
<div class="pb-button-wrap pb-align-{{ $props['align'] }}"{!! $pb !!}><a href="{{ \Qowwa\PageBuilder\Support\Media::safeLink($props['url'] ?? '#') }}" class="{{ trim($classes) }}"@if (! empty($props['new_tab'])) target="_blank" rel="noopener"@endif>{{ $props['label'] }}</a></div>
