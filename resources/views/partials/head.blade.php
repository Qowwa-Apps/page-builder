@foreach ($theme->stylesheets() as $href)
<link rel="stylesheet" href="{{ $href }}">
@endforeach
<style>{!! \Qowwa\PageBuilder\Support\Css::base() !!}</style>
@if ($tokens = \Qowwa\PageBuilder\Support\Css::tokens($theme))
<style>{!! $tokens !!}</style>
@endif
