@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null])
<label class="f"><span>{{ $label }}</span>
  <input type="{{ $type }}" name="{{ $name }}" @if (! in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endif {{ $attributes }} @error($name) aria-invalid="true" @enderror>
  @error($name)<small class="ad-err">{{ $message }}</small>@else @if ($hint)<small>{{ $hint }}</small>@endif @enderror
</label>
