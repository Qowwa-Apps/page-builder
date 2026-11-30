@foreach ($theme->stylesheets() as $href)
<link rel="stylesheet" href="{{ $href }}">
@endforeach
<style>{!! \Qowwa\PageBuilder\Support\Css::base() !!}</style>
@if ($palette = \Qowwa\PageBuilder\Support\Css::palette($theme))
<style>{!! $palette !!}</style>
@endif
@if ($tokens = \Qowwa\PageBuilder\Support\Css::tokens($theme))
<style>{!! $tokens !!}</style>
@endif
<script>{!! \Qowwa\PageBuilder\Support\Js::base() !!}</script>
