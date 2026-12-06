import Alpine from 'alpinejs';

const POLA = /\{\{(?:\s|&nbsp;)*([a-z0-9_]+)(?:\s|&nbsp;)*\}\}/gi;
const aman = (teks) => teks.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);

async function ambil(url, param) {
    const respons = await fetch(`${url}?${new URLSearchParams(param)}`, { headers: { Accept: 'application/json' } });
    const data = await respons.json().catch(() => ({}));
    if (!respons.ok) throw new Error(data.message || 'Permintaan gagal. Coba lagi.');
    return data;
}

/** Editor isi surat: format teks sederhana, disaring lagi di server. */
Alpine.data('editor', () => ({
    isian: [],
    init() {
        document.execCommand('defaultParagraphSeparator', false, 'p');
        this.salin();
    },
    salin() {
        this.$refs.nilai.value = this.$refs.lembar.innerHTML;
        this.isian = [...new Set([...this.$refs.lembar.innerHTML.matchAll(POLA)].map((m) => m[1].toLowerCase()))];
    },
    muat(html) {
        this.$refs.lembar.innerHTML = html;
        this.salin();
    },
    format(perintah) {
        this.$refs.lembar.focus();
        document.execCommand('styleWithCSS', false, false);
        document.execCommand(perintah);
        this.salin();
    },
    rata(arah) {
        const simpul = document.getSelection().anchorNode;
        const blok = (simpul?.nodeType === 1 ? simpul : simpul?.parentElement)?.closest('p,div,li,td');
        if (blok && blok !== this.$refs.lembar && this.$refs.lembar.contains(blok)) blok.setAttribute('align', arah);
        this.salin();
    },
    tempel(e) {
        e.preventDefault();
        document.execCommand('insertText', false, e.clipboardData.getData('text/plain'));
    },
    sisip(kunci) {
        this.$refs.lembar.focus();
        document.execCommand('insertText', false, `{{${kunci}}}`);
        this.salin();
    },
    isi(kunci, nilai) {
        if (!nilai.trim()) return;
        this.muat(this.$refs.lembar.innerHTML.replace(POLA, (asli, k) => (k.toLowerCase() === kunci ? aman(nilai.trim()) : asli)));
    },
}));

/** Pilih template, cari siswa/guru di Data Center, lalu isi formulir surat. */
Alpine.data('penyusun', (awal) => ({
    ...awal,
    kata: '',
    hasil: [],
    galat: '',
    sibuk: false,
    urutan: 0,
    get tipe() {
        return this.daftarTemplate.find((t) => t.id == this.template)?.subjek ?? 'umum';
    },
    init() {
        this.$watch('template', () => { this.dipilih = []; this.hasil = []; this.kata = ''; });
        if (this.otomatis) this.terapkan();
    },
    async cari() {
        const giliran = ++this.urutan;
        this.galat = '';
        if (this.kata.trim().length < 2) { this.hasil = []; return; }
        try {
            const hasil = await ambil(this.urlSubjek, { tipe: this.tipe, q: this.kata.trim() });
            if (giliran === this.urutan) this.hasil = hasil;
        } catch (e) { this.galat = e.message; }
    },
    pilih(orang) {
        if (!this.dipilih.some((o) => o.id === orang.id)) this.dipilih.push(orang);
        this.kata = '';
        this.hasil = [];
        this.urutan++;
    },
    async terapkan() {
        this.galat = '';
        this.sibuk = true;
        try {
            const param = [['template', this.template], ['keperluan', this.keperluan], ...this.dipilih.map((o) => ['id[]', o.id])];
            const data = await ambil(this.urlSiapkan, param);
            for (const k of ['perihal', 'tujuan', 'gaya', 'klasifikasi_id']) {
                if (data[k]) this.$refs.formulir.elements[k].value = data[k];
            }
            this.$dispatch('muat-isi', data.isi);
        } catch (e) { this.galat = e.message; }
        this.sibuk = false;
    },
}));

window.Alpine = Alpine;
Alpine.start();
