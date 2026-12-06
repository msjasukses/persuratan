<div>
    <label class="label" for="f-berkas">Berkas pindaian @unless($attributes->has('required')) <span class="font-normal text-redup">(opsional)</span>@endunless</label>
    <input id="f-berkas" type="file" name="berkas[]" multiple accept=".pdf,.jpg,.jpeg,.png" {{ $attributes->class('input file:mr-3 file:border-0 file:bg-transparent file:font-semibold file:text-utama') }}>
    <p class="bantuan">PDF, JPG, atau PNG. Maksimal 5 berkas, masing-masing 10 MB.</p>
    @error('berkas')<p class="galat">{{ $message }}</p>@enderror
    @error('berkas.*')<p class="galat">{{ $message }}</p>@enderror
</div>
