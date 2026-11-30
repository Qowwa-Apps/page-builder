@php($color = \Qowwa\PageBuilder\Support\Palette::key($props['color'] ?? 'default'))
@php($tag = in_array($props['level'], ['h1', 'h2', 'h3', 'h4'], true) ? $props['level'] : 'h2')
<{{ $tag }} class="{{ $cls('heading', 'pb-heading pb-align-'.$props['align'].($color !== '' && $color !== 'default' ? ' pb-color-'.$color : '').' '.($props['css_class'] ?? '')) }}"{!! $pb !!}>{{ $props['text'] }}</{{ $tag }}>
