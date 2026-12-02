@php($keys = array_keys($steps))
@php($previous = $keys[array_search($current, $keys, true) - 1] ?? null)
<div class="flex items-center justify-between border-t border-gray-100 pt-5">
    @if ($previous)
        <a href="{{ route('central.tenants.wizard.show', $previous) }}" class="btn-secondary">Back</a>
    @else
        <a href="{{ route('central.tenants.index') }}" class="btn-secondary">Cancel</a>
    @endif
    <button class="btn-primary">{{ $current === end($keys) ? 'Create tenant' : 'Continue' }}</button>
</div>
