<?php

return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'array' => ':Attribute tidak valid.',
    'date' => ':Attribute bukan tanggal yang benar.',
    'in' => ':Attribute yang dipilih tidak tersedia.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'unique' => ':Attribute sudah dipakai.',
    'confirmed' => 'Pengulangan :attribute tidak sama.',
    'current_password' => 'Kata sandi lama salah.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
    'after_or_equal' => ':Attribute tidak boleh sebelum :date.',
    'before_or_equal' => ':Attribute tidak boleh setelah :date.',
    'mimes' => ':Attribute harus berupa berkas :values.',
    'image' => ':Attribute harus berupa gambar.',
    'file' => ':Attribute harus berupa berkas.',
    'uploaded' => ':Attribute gagal diunggah. Periksa ukuran berkasnya.',
    'integer' => ':Attribute harus berupa angka.',
    'min' => ['string' => ':Attribute minimal :min karakter.', 'array' => 'Pilih minimal :min :attribute.'],
    'max' => ['string' => ':Attribute maksimal :max karakter.', 'file' => ':Attribute maksimal :max KB.', 'array' => ':Attribute maksimal :max buah.'],

    'attributes' => [
        'username' => 'nama pengguna', 'password' => 'kata sandi', 'name' => 'nama', 'sandi_lama' => 'kata sandi lama',
        'sandi_baru' => 'kata sandi baru', 'nomor_surat' => 'nomor surat', 'asal' => 'asal surat', 'tanggal_surat' => 'tanggal surat',
        'tanggal_terima' => 'tanggal terima', 'klasifikasi_id' => 'klasifikasi', 'template_surat_id' => 'jenis surat',
        'kepada' => 'penerima', 'batas_waktu' => 'batas waktu', 'tindak_lanjut' => 'tindak lanjut', 'isi' => 'isi surat',
        'berkas' => 'berkas', 'berkas.*' => 'berkas', 'kode_sekolah' => 'kode sekolah', 'format_nomor' => 'format nomor',
        'kota_surat' => 'kota', 'kop_instansi' => 'nama instansi', 'today' => 'hari ini', 'dari' => 'tanggal awal', 'sampai' => 'tanggal akhir',
    ],
];
