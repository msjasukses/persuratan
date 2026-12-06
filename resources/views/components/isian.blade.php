@props(['nama', 'label', 'nilai' => null, 'tipe' => 'text', 'pilihan' => null, 'bantuan' => null, 'kosong' => null])
@php($isi = old($nama, $nilai instanceof \DateTimeInterface ? $nilai->format('Y-m-d') : $nilai))
<div>
    <label class="label" for="f-{{ $nama }}">{{ $label }}@unless($attributes->has('required')) <span class="font-normal text-redup">(opsional)</span>@endunless</label>
    @if ($pilihan !== null)
        <select id="f-{{ $nama }}" name="{{ $nama }}" {{ $attributes->class('input') }}>
            @if ($kosong)<option value="">{{ $kosong }}</option>@endif
            @foreach ($pilihan as $k => $v)<option value="{{ $k }}" @selected((string) $isi === (string) $k)>{{ $v }}</option>@endforeach
        </select>
    @elseif ($tipe === 'textarea')
        <textarea id="f-{{ $nama }}" name="{{ $nama }}" rows="3" {{ $attributes->class('input') }}>{{ $isi }}</textarea>
    @else
        <input id="f-{{ $nama }}" type="{{ $tipe }}" name="{{ $nama }}" @if($tipe !== 'password') value="{{ $isi }}" @endif {{ $attributes->class('input') }}>
    @endif
    @if ($bantuan)<p class="bantuan">{{ $bantuan }}</p>@endif
    @error($nama)<p class="galat">{{ $message }}</p>@enderror
</div>
