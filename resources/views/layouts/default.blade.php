<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @include('page-builder::partials.head', ['theme' => $theme])
</head>
<body class="{{ $theme->bodyClass() }}">
{!! $content !!}
@foreach ($theme->scripts() as $src)
<script src="{{ $src }}" defer></script>
@endforeach
</body>
</html>
