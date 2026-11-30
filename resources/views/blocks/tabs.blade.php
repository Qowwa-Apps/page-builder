@php
    $align = in_array($props['align'] ?? '', ['start', 'center', 'end'], true) ? $props['align'] : 'center';
@endphp
<div class="{{ $cls('tabs', 'pb-tabs pb-tabs--'.$align.' '.\Qowwa\PageBuilder\Support\Palette::accentClass($props['color'] ?? null)) }}"{!! $pb !!}>
<div class="pb-tabs__list" role="tablist">@foreach ($panels as $i => $panel)<button type="button" role="tab" class="pb-tabs__tab" id="pbt-{{ $panel['id'] }}" aria-controls="pbp-{{ $panel['id'] }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}">{{ $panel['title'] }}</button>@endforeach</div>
@foreach ($panels as $i => $panel)<div class="pb-tabs__panel" role="tabpanel" id="pbp-{{ $panel['id'] }}" aria-labelledby="pbt-{{ $panel['id'] }}"@if ($i !== 0) hidden @endif{!! $panel['pb'] !!}>{!! $panel['html'] !!}</div>@endforeach
</div>
