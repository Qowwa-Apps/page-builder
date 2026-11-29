@php
    $span = $props['span'] ?? [];
    $style = collect(['base' => 'pb-span', 'md' => 'pb-span-md', 'lg' => 'pb-span-lg'])
        ->filter(fn ($v, $bp) => isset($span[$bp]))
        ->map(fn ($v, $bp) => '--'.$v.':'.(int) $span[$bp])
        ->implode(';');
@endphp
<div class="pb-col" style="{{ $style }}"{!! $pb !!}>{!! $content !!}</div>
