@extends('layouts.app')
@section('title', 'Verifikasi Usulan - '.config('app.name'))
@section('content')
<a href="{{ route('proposals.show', $proposal) }}">← Detail usulan</a><h1 class="h3 mt-2">Verifikasi Usulan</h1><p class="text-secondary">{{ $proposal->reference_number }} — {{ $proposal->subject }}</p>
<div class="alert alert-info">Periksa data, dokumen wajib, serta penilaian kinerja bila dipersyaratkan. Verifikasi dokumen dilakukan pada halaman detail.</div>
<form method="POST" action="{{ route('proposals.review.update', $proposal) }}" class="card card-body">@csrf @method('PUT')<label class="form-label">Catatan</label><textarea name="note" class="form-control mb-3" rows="5" placeholder="Wajib untuk pengembalian atau penolakan">{{ old('note') }}</textarea><div class="d-flex flex-wrap gap-2"><button name="action" value="start" class="btn btn-outline-primary">Mulai Verifikasi</button><button name="action" value="verify" class="btn btn-success" data-confirm="Nyatakan seluruh persyaratan telah valid?">Verifikasi Lengkap</button><button name="action" value="revision" class="btn btn-warning" data-confirm="Kembalikan usulan untuk diperbaiki?">Perlu Perbaikan</button><button name="action" value="reject" class="btn btn-outline-danger" data-confirm="Tolak usulan ini?">Tolak</button></div></form>
@endsection
