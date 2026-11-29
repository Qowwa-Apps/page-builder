<div class="{{ $cls('text', 'pb-text '.($props['css_class'] ?? '')) }}"{!! $pb !!}>{!! str($props['content'])->sanitizeHtml() !!}</div>
