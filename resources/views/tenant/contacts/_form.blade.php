@csrf
@php($selectedTags = collect(old('tag_ids', $contact->exists ? $contact->tags->pluck('id')->all() : []))->map(fn ($id) => (int) $id))
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="label">Name</label>
        <input id="name" name="name" value="{{ old('name', $contact->name) }}" required class="input">
        @error('name') <p class="error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $contact->email) }}" class="input">
        @error('email') <p class="error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="phone" class="label">Phone</label>
        <input id="phone" name="phone" value="{{ old('phone', $contact->phone) }}" class="input">
        @error('phone') <p class="error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="company" class="label">Company</label>
        <input id="company" name="company" value="{{ old('company', $contact->company) }}" class="input">
        @error('company') <p class="error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <span class="label">Tags</span>
        @if ($tags->isNotEmpty())
            <div class="flex flex-wrap gap-3">
                @foreach ($tags as $tag)
                    <label class="flex items-center gap-1.5 text-sm text-gray-700">
                        <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked($selectedTags->contains($tag->id))
                               class="rounded border-gray-300 text-primary focus:ring-primary">
                        {{ $tag->name }}
                    </label>
                @endforeach
            </div>
        @endif
        <input name="new_tags" value="{{ old('new_tags') }}" class="input mt-2" placeholder="Add new tags, separated by commas">
        @error('tag_ids.*') <p class="error">{{ $message }}</p> @enderror
    </div>
    @if (! $contact->exists || auth()->user()->can('share', $contact))
        <label class="flex items-center gap-2 text-sm text-gray-700 sm:col-span-2">
            <input type="checkbox" name="is_shared" value="1" @checked(old('is_shared', $contact->is_shared))
                   class="rounded border-gray-300 text-primary focus:ring-primary">
            Share with the whole team
        </label>
    @endif
</div>
<div class="flex justify-end gap-2 border-t border-gray-100 pt-5">
    <a href="{{ $contact->exists ? route('tenant.contacts.show', $contact) : route('tenant.contacts.index') }}" class="btn-secondary">Cancel</a>
    <button class="btn-primary">Save contact</button>
</div>
