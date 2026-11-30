@php
    $style = array_key_exists($props['style'] ?? '', \Qowwa\PageBuilder\Blocks\Button::STYLES) ? $props['style'] : 'solid';
    $color = \Qowwa\PageBuilder\Support\Palette::key($props['color'] ?? '') ?: 'primary';
    // Legacy keys from before colour and style were separate settings.
    $legacy = ['solid.primary' => 'button.primary', 'solid.secondary' => 'button.secondary', 'outline.primary' => 'button.outline'];
    // A site class for this exact style + colour replaces the package button; `button` only adds shape/typography.
    $mapped = $cls('button.'.$style.'.'.$color) ?: (isset($legacy[$style.'.'.$color]) ? $cls($legacy[$style.'.'.$color]) : '');
    $classes = ($mapped !== '' ? $mapped : 'pb-button pb-button--'.$style.' '.\Qowwa\PageBuilder\Support\Palette::accentClass($color))
        .' '.$cls('button').' '.($props['css_class'] ?? '');
@endphp
<div class="pb-button-wrap pb-align-{{ $props['align'] }}"{!! $pb !!}><a href="{{ \Qowwa\PageBuilder\Support\Media::safeLink($props['url'] ?? '#') }}" class="{{ trim(preg_replace('/\s+/', ' ', $classes)) }}"@if (! empty($props['new_tab'])) target="_blank" rel="noopener"@endif>{{ $props['label'] }}</a></div>
