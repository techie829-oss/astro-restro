@props(['value'])

<label {{ $attributes->merge(['class' => 'label']) }}>
    <span class="label-text font-semibold text-base-content/70">
        {{ $value ?? $slot }}
    </span>
</label>
