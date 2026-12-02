<x-central-layout title="{{ $tenant->name }} links">
    @include('central.tenants._header')

    @php($canEdit = auth()->user()->can('update', $tenant))

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @foreach (['sidebar' => ['Sidebar links', $sidebarLinks], 'footer' => ['Footer links', $footerLinks]] as $location => [$heading, $links])
                <div class="card">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h2 class="font-semibold text-gray-900">{{ $heading }}</h2>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @forelse ($links as $link)
                            <li class="px-6 py-3">
                                @if ($canEdit)
                                    <form method="POST" action="{{ route('central.tenants.links.update', [$tenant, $link]) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="location" value="{{ $location }}">
                                        <input type="hidden" name="position" value="{{ $link->position }}">
                                        @if ($location === 'sidebar')
                                            <select name="icon" class="input w-32" aria-label="Icon">
                                                @foreach ($icons as $icon)
                                                    <option value="{{ $icon }}" @selected($link->icon === $icon)>{{ $icon }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <input name="label" value="{{ $link->label }}" class="input w-40" aria-label="Label" required>
                                        <input name="url" value="{{ $link->url }}" class="input min-w-[12rem] flex-1" aria-label="URL" required>
                                        <button class="btn-secondary btn-sm">Save</button>
                                    </form>
                                    <div class="mt-2 flex items-center gap-2">
                                        @foreach (['up' => '↑ Up', 'down' => '↓ Down'] as $direction => $label)
                                            <form method="POST" action="{{ route('central.tenants.links.move', [$tenant, $link]) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="{{ $direction }}">
                                                <button class="text-xs text-gray-500 hover:text-gray-900" @disabled(($direction === 'up' && $loop->parent->first) || ($direction === 'down' && $loop->parent->last))>{{ $label }}</button>
                                            </form>
                                        @endforeach
                                        <form method="POST" action="{{ route('central.tenants.links.destroy', [$tenant, $link]) }}" data-confirm="Remove {{ $link->label }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-xs text-red-600 hover:underline">Remove</button>
                                        </form>
                                    </div>
                                @else
                                    <div class="flex items-center gap-3 text-sm">
                                        @if ($link->icon) <x-icon :name="$link->icon" class="h-4 w-4 text-gray-400" /> @endif
                                        <span class="font-medium">{{ $link->label }}</span>
                                        <span class="text-gray-500">{{ $link->url }}</span>
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="px-6 py-6 text-sm text-gray-500">No {{ $location }} links yet.</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>

        @if ($canEdit)
            <form method="POST" action="{{ route('central.tenants.links.store', $tenant) }}" class="card card-body h-fit space-y-4">
                @csrf
                <h2 class="font-semibold text-gray-900">Add a link</h2>
                <div>
                    <label for="location" class="label">Where</label>
                    <select id="location" name="location" class="input">
                        @foreach (\App\Enums\LinkLocation::cases() as $location)
                            <option value="{{ $location->value }}" @selected(old('location') === $location->value)>{{ $location->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="label" class="label">Label</label>
                    <input id="label" name="label" value="{{ old('label') }}" required class="input" placeholder="Help center">
                    @error('label') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="url" class="label">URL</label>
                    <input id="url" name="url" value="{{ old('url') }}" required class="input" placeholder="https://help.example.com">
                    @error('url') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="icon" class="label">Icon <span class="font-normal text-gray-400">(sidebar only)</span></label>
                    <select id="icon" name="icon" class="input">
                        @foreach ($icons as $icon)
                            <option value="{{ $icon }}" @selected(old('icon') === $icon)>{{ $icon }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="position" class="label">Order <span class="font-normal text-gray-400">(optional)</span></label>
                    <input id="position" name="position" type="number" min="0" value="{{ old('position') }}" class="input" placeholder="Added at the end">
                </div>
                <button class="btn-primary w-full">Add link</button>
            </form>
        @endif
    </div>
</x-central-layout>
