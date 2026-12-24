@props([
    'name',
    'label' => 'Nama Pegawai',
    'selected' => null,
    'required' => false,
    'compact' => false,
    'placeholder' => 'Ketik nama atau NIP...',
    'lookupParams' => [],
    'id' => null,
    'canQuickAdd' => null,
])
@php
    $componentId = $id ?: 'employeeLookup'.str_replace(['[', ']', '.', '-'], '', \Illuminate\Support\Str::studly($name));
    $selectedId = $selected?->id;
    $selectedName = $selected?->name ?? '';
    $selectedNip = $selected?->nip ?? '';
    $selectedPosition = $selected?->position?->name ?? '-';
    $selectedUnit = $selected?->workUnit?->name ?? '-';
    $user = auth()->user();
    $allowQuickAdd = $canQuickAdd ?? ($user && $user->hasRole(\App\Enums\UserRole::AdminKepegawaian, \App\Enums\UserRole::SystemAdmin));
@endphp
<div
    id="{{ $componentId }}"
    class="employee-lookup {{ $compact ? 'employee-lookup-compact' : '' }}"
    data-employee-lookup
    data-lookup-url="{{ route('employees.lookup') }}"
    data-lookup-params='@json($lookupParams)'
    data-required="{{ $required ? '1' : '0' }}"
    data-allow-quick-add="{{ $allowQuickAdd ? '1' : '0' }}"
>
    <input type="hidden" name="{{ $name }}" value="{{ $selectedId }}" data-employee-id>

    @if($compact)
        <label class="form-label visually-hidden" for="{{ $componentId }}Name">{{ $label }}</label>
        <div class="employee-lookup-input-wrap">
            <i class="bi bi-search employee-lookup-search-icon" aria-hidden="true"></i>
            <input
                id="{{ $componentId }}Name"
                type="search"
                class="form-control employee-lookup-name @error($name) is-invalid @enderror"
                value="{{ $selectedName }}"
                placeholder="{{ $placeholder }}"
                autocomplete="off"
                aria-autocomplete="list"
            >
            <button type="button" class="btn btn-sm employee-lookup-clear {{ $selectedId ? '' : 'd-none' }}" data-employee-clear aria-label="Bersihkan pegawai"><i class="bi bi-x-lg"></i></button>
            <div class="employee-lookup-results list-group d-none" data-employee-results role="listbox"></div>
        </div>
        <div class="small text-secondary mt-1 {{ $selectedId ? '' : 'd-none' }}" data-employee-compact-summary>
            NIP <span data-employee-nip>{{ $selectedNip }}</span> · <span data-employee-position>{{ $selectedPosition }}</span> · <span data-employee-unit>{{ $selectedUnit }}</span>
        </div>
    @else
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0" for="{{ $componentId }}Name">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
                    @if($allowQuickAdd)
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 employee-quick-add-btn" data-employee-quick-add-trigger aria-label="Tambah Pegawai Baru">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>+ Tambah Pegawai Baru
                        </button>
                    @endif
                </div>
                <div class="employee-lookup-input-wrap">
                    <i class="bi bi-search employee-lookup-search-icon" aria-hidden="true"></i>
                    <input
                        id="{{ $componentId }}Name"
                        type="search"
                        class="form-control employee-lookup-name @error($name) is-invalid @enderror"
                        value="{{ $selectedName }}"
                        placeholder="{{ $placeholder }}"
                        autocomplete="off"
                        aria-autocomplete="list"
                    >
                </div>
                <div class="form-text">Ketik nama pegawai atau gunakan kolom NIP untuk mencari Master Data Pegawai.</div>
            </div>
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label mb-0" for="{{ $componentId }}Nip">NIP</label>
                </div>
                <div class="employee-lookup-input-wrap">
                    <i class="bi bi-search employee-lookup-search-icon" aria-hidden="true"></i>
                    <input
                        id="{{ $componentId }}Nip"
                        type="search"
                        class="form-control employee-lookup-nip"
                        value="{{ $selectedNip }}"
                        placeholder="Ketik NIP..."
                        autocomplete="off"
                        aria-autocomplete="list"
                    >
                </div>
            </div>
            <div class="col-12">
                <div class="employee-lookup-results list-group d-none" data-employee-results role="listbox"></div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Jabatan</label>
                <input type="text" class="form-control bg-light" value="{{ $selectedPosition }}" data-employee-position readonly tabindex="-1">
            </div>
            <div class="col-md-6">
                <label class="form-label">Unit Kerja</label>
                <input type="text" class="form-control bg-light" value="{{ $selectedUnit }}" data-employee-unit readonly tabindex="-1">
            </div>
        </div>
        <div class="employee-lookup-selected mt-3 {{ $selectedId ? '' : 'd-none' }}" data-employee-selected>
            <div>
                <span class="employee-lookup-selected-label">Pegawai terpilih</span>
                <strong data-employee-selected-name>{{ $selectedName }}</strong>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-employee-clear>Bersihkan</button>
        </div>
    @endif

    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="invalid-feedback d-none employee-lookup-client-error" data-employee-client-error>Pilih pegawai dari hasil pencarian.</div>
</div>
