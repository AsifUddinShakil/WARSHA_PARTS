@php
    $priority = strtoupper((string) ($priority ?? 'M'));
    $classes = match ($priority) {
        'L' => 'badge badge-muted',
        'H' => 'badge badge-warning',
        'C' => 'badge badge-danger',
        default => 'badge badge-brand',
    };
@endphp
<span class="{{ $classes }}">{{ $priority }}</span>
