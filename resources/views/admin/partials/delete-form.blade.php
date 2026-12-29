<form method="POST" action="{{ $action }}" onsubmit="return confirm('{{ $confirm ?? 'Delete this record?' }}')">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger btn-sm">{{ $label ?? 'Delete' }}</button>
</form>
