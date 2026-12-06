# Persuratan Sekolah

Aplikasi surat masuk, disposisi, dan surat keluar (Laravel 13), terhubung ke aplikasi Data Center sekolah.

## Pemasangan

```bash
composer install
npm install && npm run build
cp .env.example .env          # isi DB_*, DATACENTER_*, dan ADMIN_PASSWORD
php artisan key:generate
php artisan migrate --seed
php artisan persuratan:sinkron-guru
```

Akun administrator pertama dibuat dari `ADMIN_USERNAME` dan `ADMIN_PASSWORD` di `.env`.
Untuk sinkronisasi guru harian, jalankan `php artisan schedule:run` tiap menit lewat cron.
Di server produksi pakai `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` domain asli.

## Integrasi Data Center

| Mode | Kapan dipakai | Pengaturan |
| --- | --- | --- |
| `db` | Satu server MySQL | `DATACENTER_DB_*`; sebaiknya pengguna MySQL yang hanya punya hak `SELECT` |
| `api` | Beda server | `DATACENTER_API_URL`, dan `DATACENTER_API_TOKEN` dari `php artisan api:token persuratan` di Data Center |

Yang diambil: akun login guru (NIP) dan siswa (NISN), data untuk isi surat, profil sekolah, kepala sekolah, dan logo.
Data Center hanya dibaca dan password tidak disalin. Pada mode `api`, logo kop diunggah lewat menu Pengaturan.

## Peran

| Peran | Wewenang |
| --- | --- |
| Administrator | Semua pengelolaan surat, pengguna, dan pengaturan |
| Tata Usaha | Mencatat surat masuk, membuat surat keluar, memproses permohonan |
| Kepala Sekolah | Menyetujui surat keluar dan mengirim disposisi |
| Guru/Staf | Menindaklanjuti disposisi dan mengajukan surat |
| Siswa | Mengajukan surat dan mengunduh hasilnya |

## Pengujian

`php artisan test` memakai SQLite di memori, termasuk tiruan Data Center.
