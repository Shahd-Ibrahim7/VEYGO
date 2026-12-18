@props(['label','name','type'=>'text','options'=>null])
<label class="block text-sm text-ink/70">{{ $label }}
 @if($options)
  <select name="{{ $name }}" {{ $attributes->class('field') }}>@foreach($options as $o)<option @selected(old($name,request($name))==$o)>{{ $o }}</option>@endforeach</select>
 @else
  <input name="{{ $name }}" type="{{ $type }}" {{ $attributes->merge(['value' => $type=='password' ? '' : old($name, request($name))])->class('field') }}>
 @endif
 @error($name)<span class="text-red-400">{{ $message }}</span>@enderror
</label>
