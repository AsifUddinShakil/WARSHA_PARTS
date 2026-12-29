@php($active = (bool) ($active ?? false))
<span @class(['badge', 'badge-success' => $active, 'badge-muted' => ! $active])>{{ $active ? 'Active' : 'Inactive' }}</span>
