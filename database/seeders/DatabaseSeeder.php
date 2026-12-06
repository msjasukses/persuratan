<?php

namespace Database\Seeders;

use App\Models\Klasifikasi;
use App\Models\TemplateSurat;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Data awal. Aman dijalankan ulang: yang sudah ada tidak ditimpa. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('peran', 'admin')->doesntExist()) {
            $sandi = env('ADMIN_PASSWORD') ?: throw new RuntimeException('Isi ADMIN_PASSWORD pada .env sebelum menjalankan db:seed.');
            User::create(['name' => 'Administrator', 'username' => env('ADMIN_USERNAME', 'admin'), 'password' => $sandi, 'peran' => 'admin']);
        }

        foreach ([
            ['005', 'Undangan'], ['045', 'Kearsipan'], ['090', 'Perjalanan dinas'], ['094', 'Surat tugas'], ['420', 'Pendidikan'],
            ['421.3', 'Sekolah menengah'], ['421.7', 'Kegiatan pelajar'], ['422', 'Administrasi siswa'], ['425', 'Sarana pendidikan'],
            ['800', 'Kepegawaian'], ['900', 'Keuangan'],
        ] as [$kode, $nama]) {
            Klasifikasi::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        $tabel = fn (array $baris) => '<table><tbody>'.collect($baris)
            ->map(fn ($isi, $label) => "<tr><td width=\"32%\">{$label}</td><td>: {$isi}</td></tr>")->join('').'</tbody></table>';
        $siswa = $tabel(['Nama' => '{{nama}}', 'Tempat, tanggal lahir' => '{{tempat_tanggal_lahir}}', 'NIS / NISN' => '{{nis}} / {{nisn}}',
            'Kelas' => '{{kelas}}', 'Alamat' => '{{alamat}}']);
        $acara = $tabel(['Hari, tanggal' => '{{hari_tanggal}}', 'Waktu' => '{{waktu}}', 'Tempat' => '{{tempat}}']);
        $buka = '<p>Yang bertanda tangan di bawah ini, Kepala {{sekolah}}, menerangkan bahwa:</p>';

        $template = [
            ['Surat Keterangan Siswa Aktif', '422', 'siswa', 'keterangan', 'Surat Keterangan Siswa Aktif', true,
                $buka.$siswa.'<p>adalah benar siswa aktif {{sekolah}} pada tahun ajaran {{tahun_ajaran}}.</p>'
                .'<p>Surat keterangan ini dibuat untuk keperluan {{keperluan}} dan agar dipergunakan sebagaimana mestinya.</p>'],
            ['Surat Keterangan Berkelakuan Baik', '422', 'siswa', 'keterangan', 'Surat Keterangan Berkelakuan Baik', true,
                $buka.$siswa.'<p>adalah benar siswa {{sekolah}} dan selama menjadi siswa berkelakuan baik.</p>'
                .'<p>Surat keterangan ini dibuat untuk keperluan {{keperluan}}.</p>'],
            ['Surat Tugas Guru/Staf', '094', 'guru', 'keterangan', 'Surat Tugas', false,
                '<p>Kepala {{sekolah}} menugaskan kepada:</p><p>{{daftar}}</p><p>untuk melaksanakan {{kegiatan}} pada:</p>'.$acara
                .'<p>Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab dan dilaporkan hasilnya.</p>'],
            ['Surat Keterangan Bertugas', '800', 'guru', 'keterangan', 'Surat Keterangan Bertugas', true,
                $buka.$tabel(['Nama' => '{{nama}}', 'NIP' => '{{nip}}', 'Jabatan' => '{{jabatan}}'])
                .'<p>adalah benar pendidik/tenaga kependidikan yang bertugas di {{sekolah}} pada tahun ajaran {{tahun_ajaran}}.</p>'
                .'<p>Surat keterangan ini dibuat untuk keperluan {{keperluan}}.</p>'],
            ['Panggilan Orang Tua/Wali', '422', 'siswa', 'dinas', 'Panggilan Orang Tua/Wali', false,
                '<p>Dengan hormat,</p><p>Sehubungan dengan perkembangan putra/putri Bapak/Ibu:</p>'.$tabel(['Nama' => '{{nama}}', 'Kelas' => '{{kelas}}'])
                .'<p>kami mengharapkan kehadiran Bapak/Ibu pada:</p>'.$acara
                .'<p>Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.</p>'],
            ['Undangan Rapat', '005', 'umum', 'dinas', 'Undangan Rapat', false,
                '<p>Dengan hormat,</p><p>Kami mengundang Bapak/Ibu untuk hadir dalam {{nama_rapat}} yang akan dilaksanakan pada:</p>'.$acara
                .'<p>Mengingat pentingnya acara tersebut, kami mohon Bapak/Ibu hadir tepat waktu. Atas perhatiannya kami ucapkan terima kasih.</p>'],
        ];
        foreach ($template as [$nama, $kode, $subjek, $gaya, $perihal, $ajukan, $isi]) {
            TemplateSurat::firstOrCreate(['nama' => $nama], [
                'klasifikasi_id' => Klasifikasi::where('kode', $kode)->value('id'), 'subjek' => $subjek, 'gaya' => $gaya,
                'perihal' => $perihal, 'bisa_diajukan' => $ajukan, 'isi' => $isi,
            ]);
        }
    }
}
