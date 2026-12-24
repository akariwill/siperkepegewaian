@extends('layouts.app')
@section('title', 'Akun Pengguna')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div><div class="v4-kicker">ADMINISTRASI SISTEM</div><h1 class="h3 mb-1">Akun pengguna</h1><p class="text-secondary mb-0">Kelola akses masuk, identitas pegawai, dan hak akses.</p></div>
  <a href="{{ route('system.users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Tambah akun</a>
</div>
<div class="row g-3 mb-4">
 @foreach([['Total akun',$totalAccounts,'bi-people'],['Akun aktif',$activeAccounts,'bi-person-check'],['Menunggu aktivasi',$pendingAccounts,'bi-person-lock']] as [$label,$value,$icon])
  <div class="col-md-4"><div class="card v4-stat p-3"><i class="bi {{ $icon }}"></i><span class="text-secondary small">{{ $label }}</span><strong>{{ $value }}</strong></div></div>
 @endforeach
</div>
@if($pendingAccounts)
<div class="alert alert-warning"><div><strong>Akun impor belum aktif.</strong> Buka Ubah, masukkan email resmi dan kata sandi unik, lalu aktifkan. Hak akses admin atau pejabat hanya diberikan setelah penunjukan resmi.</div></div>
@endif
<form method="GET" class="card card-body mb-3"><div class="row g-3 align-items-end">
  <div class="col-lg-5"><label class="form-label" for="search">Cari akun</label><input id="search" class="form-control" name="search" value="{{ request('search') }}" placeholder="Nama, email, atau NIP"></div>
  <div class="col-lg-3"><label class="form-label" for="role">Hak akses</label><select id="role" name="role" class="form-select"><option value="">Semua</option>@foreach($roles as $role)<option value="{{ $role->value }}" @selected(request('role')===$role->value)>{{ $role->label() }}</option>@endforeach</select></div>
  <div class="col-lg-2"><label class="form-label" for="active">Status</label><select id="active" name="active" class="form-select"><option value="">Semua</option><option value="1" @selected(request('active')==='1')>Aktif</option><option value="0" @selected(request('active')==='0')>Nonaktif</option></select></div>
  <div class="col-lg-2 d-flex gap-2"><button class="btn btn-outline-primary">Cari</button><a class="btn btn-link" href="{{ route('system.users.index') }}">Reset</a></div>
</div></form>
<div class="card"><div class="card-header bg-white"><strong>{{ $users->total() }} akun ditemukan</strong></div><div class="table-responsive"><table class="table table-hover align-middle mb-0 v4-table"><thead><tr><th>Nama / NIP</th><th>Login</th><th>Hak akses</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($users as $user)<tr><td><div class="fw-semibold">{{ $user->name }}</div><small class="text-secondary">{{ $user->employee?->nip ?? 'Tidak terhubung ke pegawai' }}</small></td><td class="text-break">{{ $user->email }} @if(str_ends_with($user->email,'@siper.invalid'))<div class="small text-secondary">Alias lokal, bukan email resmi</div>@endif</td><td>{{ $user->roleLabel() }}</td><td><span class="badge text-bg-{{ $user->is_active ? 'success' : 'secondary' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><a href="{{ route('system.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Ubah</a></td></tr>@empty<tr><td colspan="5" class="text-center py-5 text-secondary">Tidak ada akun yang sesuai pencarian.</td></tr>@endforelse
</tbody></table></div><div class="card-footer bg-white">{{ $users->links() }}</div></div>
@endsection
