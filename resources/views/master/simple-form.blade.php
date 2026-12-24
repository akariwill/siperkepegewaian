@extends('layouts.app')
@section('title', ($item->exists ? 'Ubah ' : 'Tambah ').$title)
@section('content')
<h1 class="h3 mb-4">{{ $item->exists ? 'Ubah ' : 'Tambah ' }}{{ $title }}</h1>
<form method="POST" action="{{ $item->exists ? route($routeBase.'.update', $item) : route($routeBase.'.store') }}" class="card card-body">
    @csrf
    @if($item->exists)
        @method('PUT')
    @endif
    <div class="row g-3">
        @foreach($fields as $field)
            @php
                $name = $field['name'];
                $type = $field['type'] ?? 'text';
                $raw = old($name, data_get($item, $name));
                $value = $raw instanceof \BackedEnum
                    ? $raw->value
                    : ($raw instanceof \DateTimeInterface ? $raw->format('Y-m-d') : $raw);
            @endphp
            <div class="{{ $type === 'textarea' ? 'col-12' : 'col-md-6' }}">
                <label class="form-label">
                    {{ $field['label'] }}
                    @if($field['required'] ?? false)<span class="text-danger">*</span>@endif
                </label>
                @if($type === 'select')
                    <select name="{{ $name }}" class="form-select" @required($field['required'] ?? false)>
                        <option value="">Pilih</option>
                        @foreach($field['options'] as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                @elseif($type === 'textarea')
                    <textarea name="{{ $name }}" class="form-control" rows="4" @required($field['required'] ?? false)>{{ $value }}</textarea>
                @elseif($type === 'boolean')
                    <input type="hidden" name="{{ $name }}" value="0">
                    <select name="{{ $name }}" class="form-select">
                        <option value="1" @selected((string) $value !== '0')>Aktif</option>
                        <option value="0" @selected((string) $value === '0')>Tidak Aktif</option>
                    </select>
                @else
                    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" class="form-control" @required($field['required'] ?? false)>
                @endif
            </div>
        @endforeach
    </div>
    <div class="mt-4">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ route($routeBase.'.index') }}" class="btn btn-link">Batal</a>
    </div>
</form>
@endsection
