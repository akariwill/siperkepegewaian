<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dpupr:import {--apply : Simpan ke database} {--akun-uji : Aktifkan hanya akun baru untuk uji lokal}', function () {
    $apply = (bool) $this->option('apply');
    $test = (bool) $this->option('akun-uji');
    $this->info('Database: '.\Illuminate\Support\Facades\DB::connection()->getDatabaseName());
    $this->info($apply ? 'Mode impor' : 'Mode simulasi (tidak menulis database)');
    $result = app(\App\Services\DpuprRosterImport::class)->run($apply,$test);
    $this->table(['Pemeriksaan','Jumlah'], array_map(fn($k,$v)=>[str_replace('_',' ',$k),$v],array_keys($result['counts']),array_values($result['counts'])));
    $this->warn('Dua NIP memiliki dua jabatan; jabatan utama dipertahankan bila sesuai, jabatan tambahan dicatat di database/data/dpupr-roster.json. Satu jabatan TU Gandus tidak memiliki identitas pada sumber.');
    $this->warn('Akun lama, hak akses pejabat, dan konfigurasi layanan tidak diubah. Email resmi tidak tersedia.');
    if ($result['credentials']) $this->info('Daftar login uji privat: '.$result['credentials'].' (jangan unggah atau bagikan; hapus setelah kata sandi diganti).');
    if ($apply && !$test) $this->info('Akun baru nonaktif. Administrator Sistem harus menetapkan email dan kata sandi lalu mengaktifkannya.');
    if (!$apply) $this->info('Jika sudah sesuai, jalankan kembali dengan --apply pada database salinan.');
})->purpose('Impor struktur organisasi DPUPR dan persiapan akun pegawai secara aman');
