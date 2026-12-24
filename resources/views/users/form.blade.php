@extends('layouts.app')
@section('title', ($account->exists ? 'Ubah' : 'Tambah').' Akun')
@section('content')
<div class="page-heading mb-4">
    <div><div class="page-kicker">ADMINISTRASI SISTEM</div><h1 class="h3 mb-1">{{ $account->exists ? 'Ubah' : 'Tambah' }} Akun Pengguna</h1><p class="text-secondary mb-0">Akun login tetap dipisahkan dari Master Data Pegawai dan dapat dihubungkan bila diperlukan.</p></div>
</div>
@if($account->exists && str_ends_with((string)$account->email,'@siper.invalid'))
<div class="alert alert-info"><div><strong>Akun dari impor struktur organisasi.</strong> Alias ini bukan alamat email resmi. Untuk penggunaan instansi, ganti email, atur kata sandi unik, dan aktifkan hanya setelah identitas terverifikasi.</div></div>
@endif
<form method="POST" action="{{ $account->exists ? route('system.users.update', $account) : route('system.users.store') }}" class="card app-card">
    @csrf @if($account->exists)@method('PUT')@endif
    <div class="card-body">
        <div class="section-heading"><span class="section-icon">01</span><div><div class="section-eyebrow">AKUN LOGIN</div><h2 class="h5 mb-0">Informasi Akun</h2></div></div>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Nama Akun</label><input name="name" value="{{ old('name', $account->name) }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $account->email) }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Hak akses</label><select name="role" class="form-select">@foreach($roles as $role)<option value="{{ $role->value }}" @selected(old('role', $account->role?->value) === $role->value)>{{ $role->label() }}</option>@endforeach</select></div>
            <div class="col-12">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="mb-3">
                        <h2 class="h6 mb-1">Data Pegawai (bila terkait)</h2>
                        <p class="small text-secondary mb-0">Cari pegawai dari Master Data Pegawai atau gunakan tombol <strong>+ Tambah Pegawai Baru</strong> jika data pegawai belum terdaftar.</p>
                    </div>
                    <x-employee-lookup
                        name="employee_id"
                        id="accountEmployee"
                        label="Nama Pegawai"
                        :selected="$selectedEmployee"
                        :lookup-params="['unlinked' => 1, 'include_id' => $account->employee_id]"
                        :can-quick-add="true"
                        placeholder="Ketik nama atau NIP pegawai..."
                    />
                </div>
            </div>
            <div class="col-md-6"><label class="form-label">Kata Sandi {{ $account->exists ? '(wajib untuk aktivasi akun impor; selain itu boleh kosong)' : '' }}</label><input type="password" name="password" class="form-control" @required(!$account->exists)></div>
            <div class="col-md-6"><label class="form-label">Konfirmasi Kata Sandi</label><input type="password" name="password_confirmation" class="form-control" @required(!$account->exists)></div>
            <div class="col-md-6"><label class="form-label">Status</label><select name="is_active" class="form-select"><option value="1" @selected(old('is_active', $account->is_active ?? true))>Aktif</option><option value="0" @selected(!old('is_active', $account->is_active ?? true))>Nonaktif</option></select></div>
        </div>
    </div>
    <div class="card-footer bg-white d-flex gap-2 justify-content-end"><a href="{{ route('system.users.index') }}" class="btn btn-outline-secondary">Batal</a><button class="btn btn-primary">Simpan</button></div>
</form>
@endsection
