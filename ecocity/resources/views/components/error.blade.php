@props(['field', 'id' => null])
@error($field)
    <p class="field-error" id="{{ $id ?? str_replace(['.', '[', ']'], '-', $field).'-error' }}">{{ $message }}</p>
@enderror
