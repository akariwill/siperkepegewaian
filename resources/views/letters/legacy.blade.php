@extends('layouts.app')
@section('title', 'Surat Hasil')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <a href="{{ route('proposals.show', $proposal) }}" class="text-decoration-none">← Detail usulan</a> · <a href="{{ route('letters.index') }}">Daftar finalisasi</a>
        <h1 class="h3 mt-2 mb-1">Siapkan Surat Hasil (mode lama)</h1>
        <p class="text-secondary mb-0">{{ $proposal->reference_number }} — {{ $proposal->employee->name }}</p>
    </div>
</div>

<div class="alert alert-info">
    Tidak ada template DOCX untuk kode layanan ini. Gunakan alur surat manual yang sudah tersedia. Finalisasi di sistem ini adalah finalisasi administratif oleh pejabat yang memiliki kewenangan aktif.
    Integrasi tanda tangan elektronik tersertifikasi tetap mengikuti layanan TTE resmi instansi.
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('letters.update', $proposal) }}" class="card card-body">
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="number">Nomor Surat</label>
            <input id="number" name="number" value="{{ old('number', $proposal->letter?->number) }}" class="form-control @error('number') is-invalid @enderror">
            @error('number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="letter_date">Tanggal Surat</label>
            <input id="letter_date" type="date" name="letter_date" value="{{ old('letter_date', optional($proposal->letter?->letter_date)->format('Y-m-d')) }}" class="form-control @error('letter_date') is-invalid @enderror">
            @error('letter_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="letter_type">Jenis Surat</label>
            <input id="letter_type" name="letter_type" value="{{ old('letter_type', $proposal->letter?->letter_type) }}" class="form-control @error('letter_type') is-invalid @enderror" placeholder="Contoh: Surat Persetujuan Cuti">
            @error('letter_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="subject">Perihal</label>
            <input id="subject" name="subject" value="{{ old('subject', $proposal->letter?->subject ?? $proposal->subject) }}" class="form-control @error('subject') is-invalid @enderror" required>
            @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="body">Isi Surat</label>
            <textarea id="body" name="body" rows="14" class="form-control @error('body') is-invalid @enderror" required>{{ old('body', $proposal->letter?->body) }}</textarea>
            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                <option value="draft" @selected(old('status', $proposal->letter?->status?->value) === 'draft')>Draft</option>
                <option value="ready" @selected(old('status', $proposal->letter?->status?->value) === 'ready')>Siap Difinalisasi Pejabat</option>
            </select>
            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="final_document">PDF Final dari Layanan TTE (opsional)</label>
            <input id="final_document" type="file" name="final_document" accept="application/pdf" class="form-control @error('final_document') is-invalid @enderror">
            @error('final_document')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if($proposal->letter?->final_file_path)<div class="form-text">PDF sudah tersimpan dan akan diganti hanya jika file baru diunggah.</div>@endif
        </div>
    </div>
    <button class="btn btn-primary mt-4 align-self-start">Simpan Surat</button>
</form>
@endsection
