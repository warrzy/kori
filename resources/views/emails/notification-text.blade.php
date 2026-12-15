{{ $content['title'] }}

@foreach ($content['intro'] as $line)
{{ $line }}
@endforeach
@if (! empty($content['rows']))

@foreach ($content['rows'] as $label => $value)
- {{ $label }} : {{ $value }}
@endforeach
@endif
@if (! empty($content['action']))

{{ $content['action']['label'] }} : {{ $content['action']['url'] }}
@endif
@foreach ($content['outro'] ?? [] as $line)

{{ $line }}
@endforeach

--
{{ $appName }} — gestion de caisse conforme SYSCOHADA
