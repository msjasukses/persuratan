# Panduan kerja

Aplikasi persuratan sekolah (Laravel 13, Blade, Alpine, Tailwind v4). Baca `README.md` untuk fitur dan peran.

- Teks antarmuka, kolom database, rute, dan komentar memakai bahasa Indonesia.
- Data Center (`C:\laragon\www\datacenter-msja`) hanya dibaca, selalu lewat `App\Services\DatacenterService`. Dukung mode `db` dan `api`.
- Nomor agenda dan nomor surat hanya diberikan oleh `SuratService`. Surat yang disetujui tidak boleh diubah, hanya dibatalkan.
- `surat_keluar.isi` dicetak tanpa escape, jadi wajib melewati `TemplateService::bersihkan()` sebelum disimpan.
- PHP ada di `C:\laragon\bin\php\php-8.3.31-Win32-vs16-x64`. Jalankan `php artisan test`, `vendor/bin/pint`, dan `npm run build` setelah perubahan.
