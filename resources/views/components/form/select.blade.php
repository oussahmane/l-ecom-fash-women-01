@props([
    'name',
    'label',
    'options' => [],
])

<label class="block text-start text-sm text-ink" for="{{ $name }}">
    <span>{{ $label }}</span>
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        {{ $attributes->merge(['class' => 'mt-2 w-full border border-line bg-surface px-3 py-3 text-base text-ink outline-none transition focus:border-ink']) }}
    >
        @foreach ($options as $value => $optionLabel)
            <option value="{{ $value }}">{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <span class="mt-2 block text-sm text-rosewood">{{ $message }}</span>
    @enderror
</label>
