<?php

return [
    'accepted' => ':attribute harus diterima.',
    'after_or_equal' => ':attribute harus berupa tanggal setelah atau sama dengan :date.',
    'array' => ':attribute harus berupa array.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini tidak sesuai.',
    'date' => ':attribute harus berupa tanggal yang valid.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'file' => ':attribute harus berupa berkas.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => ['numeric' => ':attribute maksimal :max.', 'file' => ':attribute maksimal :max kilobyte.', 'string' => ':attribute maksimal :max karakter.'],
    'min' => ['numeric' => ':attribute minimal :min.', 'file' => ':attribute minimal :min kilobyte.', 'string' => ':attribute minimal :min karakter.'],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'required_if' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',
    'attributes' => [
        'email' => 'email', 'password' => 'kata sandi', 'name' => 'nama', 'nip' => 'NIP',
        'subject' => 'subjek', 'proposal_type_id' => 'jenis usulan', 'document' => 'dokumen',
        'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai', 'reason' => 'alasan',
    ],
];
