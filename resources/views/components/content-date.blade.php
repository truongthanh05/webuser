@props(['date' => null])
{{ \Carbon\Carbon::parse($date ?? config('portal.content_updated_at'))->format('d/m/Y') }}
