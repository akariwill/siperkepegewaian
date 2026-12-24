@extends('layouts.app')
@section('title', 'Pengaturan Sistem')
@section('content')
<h1 class="h3 mb-4">Pengaturan Sistem</h1>
<form method="POST" action="{{ route('system.settings.update') }}" class="card card-body">
    @csrf
    @method('PUT')
    @foreach($settings->groupBy('group') as $group => $items)
        <h2 class="h6 text-uppercase text-secondary mt-3">{{ $group }}</h2>
        @foreach($items as $setting)
            <div class="mb-3">
                <label class="form-label">{{ $setting->label }}</label>
                <textarea name="settings[{{ $setting->key }}]" class="form-control" rows="2">{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                <small class="text-secondary">Kunci: {{ $setting->key }}</small>
            </div>
        @endforeach
    @endforeach
    <button class="btn btn-primary align-self-start">Simpan Pengaturan</button>
</form>
@endsection
