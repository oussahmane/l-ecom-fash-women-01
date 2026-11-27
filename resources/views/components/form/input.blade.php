@props([
    'name',
    'label',
    'type' => 'text',
])

<label class="block text-start text-sm text-ink" for="{{ $name }}">
    <span>{{ $label }}</span>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        {{ $attributes->merge(['class' => 'mt-2 w-full border border-line bg-surface px-3 py-3 text-base text-ink outline-none transition focus:border-ink']) }}
    >
    @error($name)
        <span class="mt-2 block text-sm text-rosewood">{{ $message }}</span>
    @enderror
</label>
