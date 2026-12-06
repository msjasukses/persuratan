<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 60)->primary();
            $table->text('nilai')->nullable();
        });

        // Penghitung nomor per jenis per tahun; dikunci saat dinaikkan.
        Schema::create('nomor_urut', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('terakhir')->default(0);
            $table->unique(['jenis', 'tahun']);
        });

        Schema::create('klasifikasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('template_surat', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('klasifikasi_id')->nullable()->constrained('klasifikasi')->restrictOnDelete();
            $table->string('subjek', 10)->default('umum'); // siswa | guru | umum
            $table->string('gaya', 15)->default('keterangan'); // keterangan | dinas
            $table->string('perihal');
            $table->longText('isi');
            $table->boolean('bisa_diajukan')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('surat_masuk', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_agenda');
            $table->string('nomor_surat');
            $table->string('asal');
            $table->string('perihal');
            $table->text('ringkasan')->nullable();
            $table->date('tanggal_surat');
            $table->date('tanggal_terima')->index();
            $table->string('sifat', 15)->default('biasa');
            $table->foreignId('klasifikasi_id')->nullable()->constrained('klasifikasi')->restrictOnDelete();
            $table->string('status', 15)->default('baru')->index(); // baru | disposisi | selesai
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tahun', 'nomor_agenda']);
        });

        Schema::create('disposisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuk')->cascadeOnDelete();
            $table->foreignId('dari_id')->constrained('users');
            $table->foreignId('kepada_id')->constrained('users');
            $table->string('instruksi');
            $table->text('catatan')->nullable();
            $table->date('batas_waktu')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->timestamps();
            $table->index(['kepada_id', 'selesai_pada']);
        });

        Schema::create('permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemohon_id')->constrained('users');
            $table->foreignId('template_surat_id')->constrained('template_surat')->restrictOnDelete();
            $table->string('keperluan', 500);
            $table->string('status', 15)->default('baru')->index(); // baru | diproses | selesai | ditolak
            $table->string('catatan', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('surat_keluar', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->unsignedInteger('nomor_urut')->nullable();
            $table->string('nomor_surat')->nullable()->unique();
            $table->foreignId('klasifikasi_id')->constrained('klasifikasi')->restrictOnDelete();
            $table->foreignId('permohonan_id')->nullable()->constrained('permohonan')->nullOnDelete();
            $table->string('gaya', 15)->default('dinas');
            $table->string('perihal');
            $table->string('tujuan');
            $table->string('sifat', 15)->default('biasa');
            $table->string('lampiran', 100)->nullable();
            $table->longText('isi');
            $table->date('tanggal_surat')->index();
            $table->string('status', 15)->default('draf')->index(); // draf | diajukan | revisi | disetujui | batal
            $table->string('catatan', 500)->nullable();
            $table->string('kode_verifikasi', 40)->nullable()->unique();
            // Salinan kop & penanda tangan saat disetujui, supaya arsip tidak
            // berubah ketika kepala sekolah atau profil sekolah berganti.
            $table->json('cap')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users');
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tahun', 'nomor_urut']);
        });

        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->morphs('pemilik');
            $table->string('nama');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->timestamps();
        });

        Schema::create('riwayat', function (Blueprint $table) {
            $table->id();
            $table->morphs('subjek');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi');
            $table->string('keterangan', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['riwayat', 'berkas', 'surat_keluar', 'permohonan', 'disposisi', 'surat_masuk',
            'template_surat', 'klasifikasi', 'nomor_urut', 'pengaturan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
