@props(['nilai' => '', 'penanda' => []])
<div class="panel" x-data="editor" @muat-isi.window="muat($event.detail)">
    <div class="sticky top-0 z-10 flex flex-wrap items-center gap-1 rounded-t-lg border-b border-garis bg-white px-3 py-2" role="toolbar" aria-label="Format teks">
        @foreach (['bold' => ['B', 'Tebal', 'font-bold'], 'italic' => ['I', 'Miring', 'italic'], 'underline' => ['U', 'Garis bawah', 'underline'],
            'insertUnorderedList' => ['• Daftar', 'Daftar butir', ''], 'insertOrderedList' => ['1. Daftar', 'Daftar angka', ''], 'undo' => ['Urungkan', 'Urungkan', '']] as $k => [$t, $judul, $kelas])
            <button type="button" class="min-h-9 min-w-9 rounded px-2.5 text-sm hover:bg-kanvas {{ $kelas }}" title="{{ $judul }}" aria-label="{{ $judul }}" @mousedown.prevent @click="format('{{ $k }}')">{{ $t }}</button>
        @endforeach
        @foreach (['left' => 'Kiri', 'center' => 'Tengah', 'justify' => 'Rata'] as $k => $t)
            <button type="button" class="min-h-9 rounded px-2.5 text-sm hover:bg-kanvas" @mousedown.prevent @click="rata('{{ $k }}')">{{ $t }}</button>
        @endforeach
        @if ($penanda)
            <select class="input ml-auto w-auto" aria-label="Sisipkan data" @change="sisip($event.target.value); $event.target.value = ''">
                <option value="">Sisipkan data…</option>
                @foreach ($penanda as $grup => $isi)<optgroup label="{{ $grup }}">@foreach ($isi as $p)<option value="{{ $p }}">{{ str_replace('_', ' ', $p) }}</option>@endforeach</optgroup>@endforeach
            </select>
        @endif
    </div>
    @unless ($penanda)
        <div x-cloak x-show="isian.length" class="border-b border-garis bg-amber-50 px-5 py-4">
            <p class="mb-3 text-sm font-semibold text-amber-900">Lengkapi isian berikut sebelum surat diajukan</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <template x-for="k in isian" :key="k">
                    <label class="text-sm"><span class="mb-1 block first-letter:uppercase" x-text="k.replaceAll('_', ' ')"></span>
                        <input class="input" @change="isi(k, $event.target.value)" @keydown.enter.prevent="isi(k, $event.target.value)"></label>
                </template>
            </div>
        </div>
    @endunless
    <div class="lembar" x-ref="lembar" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Isi surat" @input="salin()" @paste="tempel($event)">{!! $nilai !!}</div>
    <textarea name="isi" x-ref="nilai" hidden></textarea>
    @error('isi')<p class="galat px-5 pb-4">{{ $message }}</p>@enderror
</div>
