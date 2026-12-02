@php($disabled = $disabled ?? false)
<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="app_name" class="label">App name</label>
        <input id="app_name" name="app_name" value="{{ old('app_name', $values['app_name'] ?? '') }}" class="input" placeholder="{{ $placeholderName }}" @disabled($disabled)>
        <p class="hint">Shown in the sidebar, browser title and login page. Defaults to the tenant name.</p>
        @error('app_name') <p class="error">{{ $message }}</p> @enderror
    </div>
    @foreach (['primary_color' => 'Primary color', 'accent_color' => 'Accent color'] as $field => $label)
        <div>
            <label for="{{ $field }}" class="label">{{ $label }}</label>
            <div class="flex items-center gap-2">
                <input type="color" value="{{ old($field, $values[$field] ?? '') }}" class="h-10 w-12 cursor-pointer rounded border border-gray-300 p-1"
                       oninput="document.getElementById('{{ $field }}').value = this.value.toUpperCase()" @disabled($disabled)>
                <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $values[$field] ?? '') }}" required class="input font-mono" maxlength="7" @disabled($disabled)>
            </div>
            @error($field) <p class="error">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <div class="sm:col-span-2">
        <label for="support_email" class="label">Support email</label>
        <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $values['support_email'] ?? '') }}" class="input" placeholder="support@example.com" @disabled($disabled)>
        @error('support_email') <p class="error">{{ $message }}</p> @enderror
    </div>
    @foreach (['logo' => ['Logo', 'PNG, JPG, WEBP or GIF up to 1 MB.', $logoUrl ?? null], 'favicon' => ['Favicon', 'PNG or ICO up to 512 KB.', $faviconUrl ?? null]] as $field => [$label, $hint, $current])
        <div>
            <label for="{{ $field }}" class="label">{{ $label }}</label>
            @if ($current)
                <div class="mb-2 flex items-center gap-3">
                    <img src="{{ $current }}" alt="Current {{ $field }}" class="h-10 w-auto rounded border border-gray-200 bg-white p-1">
                    @unless ($disabled)
                        <label class="flex items-center gap-1 text-xs text-gray-600">
                            <input type="checkbox" name="remove_{{ $field }}" value="1" class="rounded border-gray-300 text-red-600"> Remove
                        </label>
                    @endunless
                </div>
            @endif
            <input id="{{ $field }}" name="{{ $field }}" type="file" accept="{{ $field === 'logo' ? 'image/png,image/jpeg,image/webp,image/gif' : 'image/png,image/x-icon,.ico' }}"
                   class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium" @disabled($disabled)>
            <p class="hint">{{ $hint }}</p>
            @error($field) <p class="error">{{ $message }}</p> @enderror
        </div>
    @endforeach
</div>
