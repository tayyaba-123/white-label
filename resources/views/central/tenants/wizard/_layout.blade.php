@php($keys = array_keys($steps))
@php($currentIndex = array_search($current, $keys, true))
<a href="{{ route('central.tenants.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; All tenants</a>
<h1 class="page-title mt-2">New tenant</h1>
<p class="mt-1 text-sm text-gray-500">Step {{ $currentIndex + 1 }} of {{ count($steps) }}: {{ $steps[$current] }}</p>

<ol class="mt-6 flex flex-wrap items-center gap-2 text-sm">
    @foreach ($steps as $key => $label)
        @php($index = $loop->index)
        <li class="flex items-center gap-2">
            @if ($index < $currentIndex)
                <a href="{{ route('central.tenants.wizard.show', $key) }}" class="flex items-center gap-2 font-medium text-primary">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-primary text-xs text-white">&check;</span>
                    {{ $label }}
                </a>
            @elseif ($index === $currentIndex)
                <span class="flex items-center gap-2 font-semibold text-gray-900">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-primary text-xs text-primary">{{ $index + 1 }}</span>
                    {{ $label }}
                </span>
            @else
                <span class="flex items-center gap-2 text-gray-400">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-gray-200 text-xs">{{ $index + 1 }}</span>
                    {{ $label }}
                </span>
            @endif
            @unless ($loop->last)
                <span class="mx-1 h-px w-8 bg-gray-300"></span>
            @endunless
        </li>
    @endforeach
</ol>
