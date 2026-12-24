import { Modal } from 'bootstrap';

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('button[data-confirm]').forEach((button) => {
    button.addEventListener('click', (event) => {
        if (!window.confirm(button.dataset.confirm)) {
            event.preventDefault();
        }
    });
});


 // -------------------------------------------------------------
// PROPOSAL TYPE & LEAVE FORM
// -------------------------------------------------------------

const proposalType = document.querySelector('#proposalType');
const leaveFields = document.querySelector('#leaveFields');
const leaveType = document.querySelector('#leaveType');
const startDate = document.querySelector('#startDate');
const endDate = document.querySelector('#endDate');
const endDateHelp = document.querySelector('#endDateHelp');

const selectedProposalIsLeave = () =>
    proposalType?.selectedOptions[0]?.dataset.leave === '1';

const selectedLeaveOption = () =>
    leaveType?.selectedOptions[0] ?? null;

const selectedLeaveIsMaternity = () =>
    selectedLeaveOption()?.dataset.maternity === '1';

const selectedLeaveIsCollective = () =>
    selectedLeaveOption()?.dataset.collective === '1';

const parseDateSet = (value) => {
    try {
        const parsed = JSON.parse(value || '[]');

        return new Set(
            Array.isArray(parsed)
                ? parsed.filter((date) => typeof date === 'string')
                : []
        );
    } catch (error) {
        console.warn('Gagal membaca daftar tanggal libur.', error);
        return new Set();
    }
};

const holidayDates = parseDateSet(
    leaveFields?.dataset.holidayDates
);

const collectiveLeaveDates = parseDateSet(
    leaveFields?.dataset.collectiveLeaveDates
);

const sortedCollectiveLeaveDates = [
    ...collectiveLeaveDates,
].sort();

// Parse tanggal sebagai tanggal lokal, bukan UTC.
const parseLocalDate = (value) => {
    if (!value) {
        return null;
    }

    const parts = value.split('-').map(Number);

    if (
        parts.length !== 3 ||
        !parts.every(Number.isFinite)
    ) {
        return null;
    }

    const [year, month, day] = parts;
    const date = new Date(year, month - 1, day);

    if (
        date.getFullYear() !== year ||
        date.getMonth() !== month - 1 ||
        date.getDate() !== day
    ) {
        return null;
    }

    return date;
};

// Meniru Carbon addMonthsNoOverflow() pada Laravel.
const addMonthsNoOverflow = (date, months) => {
    const targetMonth = new Date(
        date.getFullYear(),
        date.getMonth() + months,
        1
    );

    const lastDay = new Date(
        targetMonth.getFullYear(),
        targetMonth.getMonth() + 1,
        0
    ).getDate();

    return new Date(
        targetMonth.getFullYear(),
        targetMonth.getMonth(),
        Math.min(date.getDate(), lastDay)
    );
};

const formatLocalDate = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

const addDays = (date, days) => {
    const result = new Date(date);
    result.setDate(result.getDate() + days);
    return result;
};

const updateEndDateHelp = (message = '') => {
    if (!endDateHelp) {
        return;
    }

    endDateHelp.textContent = message;
    endDateHelp.classList.toggle('d-none', !message);
};

// Sabtu, Minggu, dan hari libur terdaftar bukan hari kerja.
const isWorkingDay = (date) => {
    const day = date.getDay();
    const dateString = formatLocalDate(date);

    return (
        day !== 0 &&
        day !== 6 &&
        !holidayDates.has(dateString)
    );
};

// Mencari tanggal terakhir yang tidak melewati batas hari kerja.
// Akhir pekan dan hari libur setelah hari kerja terakhir tetap diizinkan.
const calculateMaxWorkingEndDate = (start, maxDays) => {
    if (!start || !Number.isInteger(maxDays) || maxDays < 1) {
        return null;
    }

    const cursor = new Date(start);
    let countedDays = 0;

    for (let guard = 0; guard < 3660; guard += 1) {
        if (isWorkingDay(cursor)) {
            countedDays += 1;
        }

        if (countedDays === maxDays) {
            cursor.setDate(cursor.getDate() + 1);

            // Lewati hari nonkerja setelah hari kerja terakhir.
            for (
                let nextGuard = 0;
                nextGuard < 3660 && !isWorkingDay(cursor);
                nextGuard += 1
            ) {
                cursor.setDate(cursor.getDate() + 1);
            }

            cursor.setDate(cursor.getDate() - 1);

            return cursor;
        }

        cursor.setDate(cursor.getDate() + 1);
    }

    return null;
};

const resetDateConstraints = () => {
    if (startDate) {
        startDate.removeAttribute('min');
        startDate.removeAttribute('max');
        startDate.setCustomValidity('');
    }

    if (endDate) {
        endDate.removeAttribute('min');
        endDate.removeAttribute('max');
        endDate.setCustomValidity('');
    }
};

// Validasi tambahan untuk tanggal yang diketik manual.
const validateLeaveDates = () => {
    startDate?.setCustomValidity('');
    endDate?.setCustomValidity('');

    if (!selectedProposalIsLeave()) {
        return;
    }

    const option = selectedLeaveOption();

    if (!option?.value || !startDate || !endDate) {
        return;
    }

    const startValue = startDate.value;
    const endValue = endDate.value;
    const start = parseLocalDate(startValue);
    const end = parseLocalDate(endValue);

    if (!startValue || !start) {
        return;
    }

    const isMaternity = selectedLeaveIsMaternity();
    const isCollective = selectedLeaveIsCollective();

    const maxMonths = Number.parseInt(
        option.dataset.maxMonths || '0',
        10
    );

    const maxDays = Number.parseInt(
        option.dataset.maxDays || '0',
        10
    );

    const dayBasis = option.dataset.dayBasis || '';

    if (isMaternity) {
        const expectedEnd = addMonthsNoOverflow(start, 3);
        expectedEnd.setDate(expectedEnd.getDate() - 1);

        if (
            endValue &&
            endValue !== formatLocalDate(expectedEnd)
        ) {
            endDate.setCustomValidity(
                'Tanggal selesai cuti melahirkan harus otomatis mengikuti tanggal mulai.'
            );
        }

        return;
    }

    if (isCollective) {
        if (collectiveLeaveDates.size === 0) {
            endDate.setCustomValidity(
                'Daftar tanggal Cuti Bersama belum tersedia. Hubungi Admin Kepegawaian.'
            );
            return;
        }

        if (!collectiveLeaveDates.has(startValue)) {
            startDate.setCustomValidity(
                'Tanggal mulai harus merupakan tanggal Cuti Bersama resmi.'
            );
        }

        if (!endValue || !end) {
            return;
        }

        if (!collectiveLeaveDates.has(endValue)) {
            endDate.setCustomValidity(
                'Tanggal selesai harus merupakan tanggal Cuti Bersama resmi.'
            );
            return;
        }

        if (endValue < startValue) {
            endDate.setCustomValidity(
                'Tanggal selesai tidak boleh sebelum tanggal mulai.'
            );
            return;
        }

        // Hari kerja di dalam rentang harus termasuk Cuti Bersama
        // atau hari libur resmi yang terdaftar.
        const cursor = new Date(start);

        for (let guard = 0; cursor <= end && guard < 3660; guard += 1) {
            const dateString = formatLocalDate(cursor);
            const day = cursor.getDay();
            const isWeekend = day === 0 || day === 6;

            if (
                !isWeekend &&
                !holidayDates.has(dateString) &&
                !collectiveLeaveDates.has(dateString)
            ) {
                endDate.setCustomValidity(
                    `Tanggal ${dateString} bukan tanggal Cuti Bersama atau hari libur resmi dalam sistem.`
                );
                return;
            }

            cursor.setDate(cursor.getDate() + 1);
        }

        return;
    }

    if (!endValue || !end) {
        return;
    }

    if (endValue < startValue) {
        endDate.setCustomValidity(
            'Tanggal selesai tidak boleh sebelum tanggal mulai.'
        );
        return;
    }

    // Batas berdasarkan bulan kalender.
    if (maxMonths > 0) {
        const maxEnd = addMonthsNoOverflow(start, maxMonths);
        maxEnd.setDate(maxEnd.getDate() - 1);

        if (end > maxEnd) {
            endDate.setCustomValidity(
                `Rentang cuti maksimal ${maxMonths} bulan kalender. Tanggal selesai paling lambat ${formatLocalDate(maxEnd)}.`
            );
        }

        return;
    }

    // Batas berdasarkan jumlah hari kerja.
    if (maxDays > 0 && dayBasis.includes('working')) {
        const maxEnd = calculateMaxWorkingEndDate(start, maxDays);

        if (maxEnd && end > maxEnd) {
            endDate.setCustomValidity(
                `Rentang cuti maksimal ${maxDays} hari kerja. Tanggal selesai paling lambat ${formatLocalDate(maxEnd)}.`
            );
        }

        return;
    }

    // Batas berdasarkan jumlah hari kalender, jika ditentukan master data.
    if (maxDays > 0 && dayBasis.includes('calendar')) {
        const maxEnd = addDays(start, maxDays - 1);

        if (end > maxEnd) {
            endDate.setCustomValidity(
                `Rentang cuti maksimal ${maxDays} hari kalender. Tanggal selesai paling lambat ${formatLocalDate(maxEnd)}.`
            );
        }
    }
};

const syncLeaveForm = () => {
    if (!proposalType || !leaveFields) {
        return;
    }

    const isLeave = selectedProposalIsLeave();
    const option = selectedLeaveOption();

    const isMaternity =
        isLeave && selectedLeaveIsMaternity();

    const isCollective =
        isLeave && selectedLeaveIsCollective();

    // Jika sebelumnya melahirkan, kembalikan tanggal akhir ke mode manual
    // saat pengguna beralih ke jenis pengajuan lain.
    if (endDate?.readOnly && !isMaternity) {
        endDate.value = '';
    }

    leaveFields.classList.toggle('d-none', !isLeave);

    leaveFields.querySelectorAll('input, select, textarea').forEach((field) => {
        if (
            ['leave_type_id', 'start_date', 'reason'].includes(field.name)
        ) {
            field.required = isLeave;
        }

        if (field.name === 'end_date') {
            field.required = isLeave && !isMaternity;
        }
    });

    if (endDate) {
        endDate.readOnly = isMaternity;
    }

    resetDateConstraints();

    if (!isLeave) {
        updateEndDateHelp();
        return;
    }

    if (!option?.value || !startDate || !endDate) {
        updateEndDateHelp();
        return;
    }

    const start = parseLocalDate(startDate.value);
    const maxMonths = Number.parseInt(
        option.dataset.maxMonths || '0',
        10
    );

    const maxDays = Number.parseInt(
        option.dataset.maxDays || '0',
        10
    );

    const dayBasis = option.dataset.dayBasis || '';

    if (startDate.value) {
        endDate.min = startDate.value;
    }

    // CUTI MELAHIRKAN: 3 bulan kalender, termasuk tanggal mulai.
    if (isMaternity) {
        if (!start) {
            endDate.value = '';
            updateEndDateHelp(
                'Pilih tanggal mulai untuk menghitung tanggal selesai cuti melahirkan secara otomatis.'
            );

            validateLeaveDates();
            return;
        }

        const maternityEnd = addMonthsNoOverflow(start, 3);
        maternityEnd.setDate(maternityEnd.getDate() - 1);

        endDate.value = formatLocalDate(maternityEnd);
        endDate.max = formatLocalDate(maternityEnd);

        updateEndDateHelp(
            `Tanggal selesai dihitung otomatis selama 3 bulan kalender. Tanggal akhir: ${formatLocalDate(maternityEnd)}.`
        );

        validateLeaveDates();
        return;
    }

    // CUTI BERSAMA: batasi rentang dengan daftar tanggal resmi.
    if (isCollective) {
        if (sortedCollectiveLeaveDates.length > 0) {
            const firstDate = sortedCollectiveLeaveDates[0];
            const lastDate =
                sortedCollectiveLeaveDates[
                    sortedCollectiveLeaveDates.length - 1
                ];

            startDate.min = firstDate;
            startDate.max = lastDate;

            endDate.min = startDate.value || firstDate;
            endDate.max = lastDate;
        }

        updateEndDateHelp(
            'Tanggal mulai dan selesai harus merupakan tanggal Cuti Bersama resmi. Rentang tidak boleh mencakup hari kerja biasa yang bukan hari libur resmi.'
        );

        validateLeaveDates();
        return;
    }

    // CUTI BESAR, ALASAN PENTING, DAN CLTN:
    // hitung batas akhir berdasarkan bulan kalender.
    if (maxMonths > 0) {
        if (!start) {
            updateEndDateHelp(
                `Pilih tanggal mulai untuk menghitung batas maksimal ${maxMonths} bulan kalender.`
            );

            validateLeaveDates();
            return;
        }

        const maxEnd = addMonthsNoOverflow(start, maxMonths);
        maxEnd.setDate(maxEnd.getDate() - 1);

        endDate.max = formatLocalDate(maxEnd);

        updateEndDateHelp(
            `Maksimal ${maxMonths} bulan kalender. Tanggal selesai paling lambat ${formatLocalDate(maxEnd)}.`
        );

        validateLeaveDates();
        return;
    }

    // CUTI TAHUNAN dan jenis lain yang mempunyai batas hari kerja.
    if (maxDays > 0 && dayBasis.includes('working')) {
        if (!start) {
            updateEndDateHelp(
                `Pilih tanggal mulai untuk menghitung batas maksimal ${maxDays} hari kerja.`
            );

            validateLeaveDates();
            return;
        }

        const maxEnd = calculateMaxWorkingEndDate(start, maxDays);

        if (maxEnd) {
            endDate.max = formatLocalDate(maxEnd);

            updateEndDateHelp(
                `Maksimal ${maxDays} hari kerja. Akhir pekan dan hari libur terdaftar tidak dihitung. Tanggal selesai paling lambat ${formatLocalDate(maxEnd)}.`
            );
        } else {
            updateEndDateHelp(
                `Batas maksimal ${maxDays} hari kerja tidak dapat dihitung. Periksa data hari libur.`
            );
        }

        validateLeaveDates();
        return;
    }

    // Jenis cuti dengan batas hari kalender pada master data.
    if (maxDays > 0 && dayBasis.includes('calendar')) {
        if (!start) {
            updateEndDateHelp(
                `Pilih tanggal mulai untuk menghitung batas maksimal ${maxDays} hari kalender.`
            );

            validateLeaveDates();
            return;
        }

        const maxEnd = addDays(start, maxDays - 1);
        endDate.max = formatLocalDate(maxEnd);

        updateEndDateHelp(
            `Maksimal ${maxDays} hari kalender. Tanggal selesai paling lambat ${formatLocalDate(maxEnd)}.`
        );

        validateLeaveDates();
        return;
    }

    // CUTI SAKIT atau jenis cuti tanpa batas durasi otomatis.
    updateEndDateHelp(
        'Pilih tanggal sesuai surat keterangan dan dokumen pendukung. Pengajuan tetap diperiksa oleh Admin Kepegawaian.'
    );

    validateLeaveDates();
};

if (proposalType && leaveFields) {
    proposalType.addEventListener('change', syncLeaveForm);
    leaveType?.addEventListener('change', syncLeaveForm);

    startDate?.addEventListener('input', syncLeaveForm);
    startDate?.addEventListener('change', syncLeaveForm);

    endDate?.addEventListener('input', validateLeaveDates);
    endDate?.addEventListener('change', validateLeaveDates);

    const leaveForm = leaveFields.closest('form');

    leaveForm?.addEventListener('submit', (event) => {
        syncLeaveForm();
        validateLeaveDates();

        if (!leaveForm.checkValidity()) {
            event.preventDefault();
            leaveForm.reportValidity();
        }
    });

    syncLeaveForm();
}

// -------------------------------------------------------------
// SERVICE REQUIREMENT PREVIEW
// -------------------------------------------------------------

const decodeRequirements = (encoded) => {
    if (!encoded) {
        return [];
    }

    try {
        const binary = window.atob(encoded);
        const bytes = Uint8Array.from(
            binary,
            (char) => char.charCodeAt(0)
        );

        return JSON.parse(new TextDecoder('utf-8').decode(bytes));
    } catch (error) {
        console.warn(
            'Gagal membaca konfigurasi persyaratan layanan.',
            error
        );

        return [];
    }
};

const requirementPreview = document.querySelector(
    '#serviceRequirementPreview'
);

if (proposalType && requirementPreview) {
    const badges = document.querySelector('#serviceRequirementBadges');
    const list = document.querySelector('#serviceRequirementList');

    const renderServiceRequirements = () => {
        const option = proposalType.options[proposalType.selectedIndex];

        if (!option?.value) {
            requirementPreview.classList.add('d-none');
            return;
        }

        requirementPreview.classList.remove('d-none');

        const requirements = decodeRequirements(
            option.dataset.requirements
        );

        const stages = [
            ['Persetujuan', option.dataset.approval === '1'],
            ['Surat', option.dataset.letter === '1'],
            ['Penerusan', option.dataset.forwarding === '1'],
            ['Hasil eksternal', option.dataset.externalResult === '1'],
        ];

        if (badges) {
            badges.innerHTML = stages.map(([label, enabled]) =>
                `<span class="badge ${
                    enabled ? 'text-bg-primary' : 'text-bg-light'
                }">${label}: ${enabled ? 'Ya' : 'Tidak'}</span>`
            ).join('');
        }

        if (list) {
            if (requirements.length === 0) {
                list.innerHTML =
                    '<div class="text-secondary small">Belum ada persyaratan khusus yang dikonfigurasi untuk layanan ini. Dokumen pendukung tambahan tetap dapat diunggah setelah draft dibuat.</div>';

                return;
            }

            list.innerHTML = requirements.map((requirement) => {
                const type = requirement.is_required
                    ? 'Wajib'
                    : 'Opsional';

                const performance = requirement.requires_performance
                    ? ` · Kinerja ${
                        requirement.performance_years || 1
                    } tahun/periode`
                    : '';

                const extensions = requirement.allowed_extensions
                    ? ` · ${requirement.allowed_extensions.toUpperCase()}`
                    : '';

                const max = requirement.max_kb
                    ? ` · Maks. ${
                        Math.round(
                            requirement.max_kb / 1024 * 10
                        ) / 10
                    } MB`
                    : '';

                return `<div class="document-requirement-item">
                    <span class="fw-semibold">${requirement.name}</span>
                    <span class="badge ms-2 ${
                        requirement.is_required
                            ? 'text-bg-danger'
                            : 'text-bg-secondary'
                    }">${type}</span>
                    <div class="small text-secondary mt-1">
                        ${extensions}${max}${performance}
                    </div>
                </div>`;
            }).join('');
        }
    };

    proposalType.addEventListener('change', renderServiceRequirements);
    renderServiceRequirements();
}

// -------------------------------------------------------------
// EMPLOYEE LOOKUP & QUICK ADD INTEGRATION
// -------------------------------------------------------------

const employeeLookups = document.querySelectorAll(
    '[data-employee-lookup]'
);

let activeQuickAddLookup = null;

const quickAddModalEl = document.querySelector('#employeeQuickAddModal');
const quickAddForm = document.querySelector('#employeeQuickAddForm');

let quickAddModalInstance = null;

if (quickAddModalEl) {
    quickAddModalInstance = Modal.getOrCreateInstance(quickAddModalEl);
}

const resetQuickAddModalErrors = () => {
    if (!quickAddForm) {
        return;
    }

    quickAddForm.querySelectorAll('.is-invalid').forEach((input) => {
        input.classList.remove('is-invalid');
    });

    quickAddForm.querySelectorAll('[data-error-for]').forEach((element) => {
        element.textContent = '';
        element.classList.add('d-none');
    });

    const generalErr = quickAddForm.querySelector(
        '[data-modal-general-error]'
    );

    if (generalErr) {
        generalErr.textContent = '';
        generalErr.classList.add('d-none');
    }
};

const openQuickAddModal = (targetLookupRoot) => {
    if (!quickAddModalEl || !quickAddForm) {
        return;
    }

    activeQuickAddLookup = targetLookupRoot;
    resetQuickAddModalErrors();

    // Isi data awal berdasarkan pencarian pegawai yang sudah dilakukan.
    const typedName = targetLookupRoot
        .querySelector('.employee-lookup-name')
        ?.value?.trim() || '';

    const typedNip = targetLookupRoot
        .querySelector('.employee-lookup-nip')
        ?.value?.trim() || '';

    const nipInput = quickAddForm.querySelector('#quickAddNip');
    const nameInput = quickAddForm.querySelector('#quickAddName');

    if (nipInput && typedNip) {
        nipInput.value = typedNip;
    } else if (
        nipInput &&
        typedName &&
        /^\d+$/.test(typedName)
    ) {
        nipInput.value = typedName;
    }

    if (
        nameInput &&
        typedName &&
        !/^\d+$/.test(typedName)
    ) {
        nameInput.value = typedName;
    }

    quickAddModalInstance.show();

    window.setTimeout(() => {
        if (nipInput && !nipInput.value) {
            nipInput.focus();
        } else if (nameInput) {
            nameInput.focus();
        }
    }, 200);
};

if (quickAddForm) {
    quickAddForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        resetQuickAddModalErrors();

        const submitBtn = quickAddForm.querySelector('#quickAddSubmitBtn');
        const spinner = submitBtn?.querySelector('.spinner-border');
        const btnText = submitBtn?.querySelector('.btn-text');

        if (submitBtn) {
            submitBtn.disabled = true;
        }

        if (spinner) {
            spinner.classList.remove('d-none');
        }

        if (btnText) {
            btnText.textContent = 'Menyimpan...';
        }

        try {
            const formData = new FormData(quickAddForm);

            const token = document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content');

            const response = await fetch(quickAddForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token || '',
                },
                body: formData,
                credentials: 'same-origin',
            });

            const result = await response.json();

            if (!response.ok) {
                if (response.status === 422 && result.errors) {
                    Object.entries(result.errors).forEach(
                        ([field, messages]) => {
                            const input = quickAddForm.querySelector(
                                `[name="${field}"]`
                            );

                            if (input) {
                                input.classList.add('is-invalid');
                            }

                            const errorEl = quickAddForm.querySelector(
                                `[data-error-for="${field}"]`
                            );

                            if (errorEl) {
                                errorEl.textContent = Array.isArray(messages)
                                    ? messages[0]
                                    : messages;

                                errorEl.classList.remove('d-none');
                            }
                        }
                    );
                } else {
                    const generalErr = quickAddForm.querySelector(
                        '[data-modal-general-error]'
                    );

                    if (generalErr) {
                        generalErr.textContent =
                            result.message ||
                            'Terjadi kesalahan saat menyimpan pegawai. Silakan coba kembali.';

                        generalErr.classList.remove('d-none');
                    }
                }

                return;
            }

            // Masukkan pegawai yang berhasil dibuat ke form pencarian.
            if (activeQuickAddLookup && result.data) {
                setLookupSelection(activeQuickAddLookup, result.data);
            }

            quickAddForm.reset();
            quickAddModalInstance.hide();
        } catch (error) {
            console.error('Quick Add failed:', error);

            const generalErr = quickAddForm.querySelector(
                '[data-modal-general-error]'
            );

            if (generalErr) {
                generalErr.textContent =
                    'Koneksi gagal atau sesi telah berakhir. Muat ulang halaman.';

                generalErr.classList.remove('d-none');
            }
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
            }

            if (spinner) {
                spinner.classList.add('d-none');
            }

            if (btnText) {
                btnText.textContent = 'Simpan & Pilih Pegawai';
            }
        }
    });
}

document.addEventListener('click', (event) => {
    const trigger = event.target.closest(
        '[data-employee-quick-add-trigger]'
    );

    if (trigger) {
        event.preventDefault();

        const root = trigger.closest('[data-employee-lookup]');

        if (root) {
            openQuickAddModal(root);
        }
    }
});

const buildLookupUrl = (root, query) => {
    const url = new URL(
        root.dataset.lookupUrl,
        window.location.origin
    );

    url.searchParams.set('q', query);

    try {
        const params = JSON.parse(root.dataset.lookupParams || '{}');

        Object.entries(params).forEach(([key, value]) => {
            if (
                value !== null &&
                value !== undefined &&
                value !== ''
            ) {
                url.searchParams.set(key, value);
            }
        });
    } catch (error) {
        console.warn('Parameter pencarian pegawai tidak valid.', error);
    }

    return url;
};

const setLookupSelection = (root, employee) => {
    const idInput = root.querySelector('[data-employee-id]');
    const nameInput = root.querySelector('.employee-lookup-name');
    const nipInput = root.querySelector('.employee-lookup-nip');
    const results = root.querySelector('[data-employee-results]');
    const selectedCard = root.querySelector('[data-employee-selected]');
    const compactSummary = root.querySelector(
        '[data-employee-compact-summary]'
    );
    const clearButton = root.querySelector('[data-employee-clear]');
    const clientError = root.querySelector(
        '[data-employee-client-error]'
    );

    idInput.value = employee?.id || '';

    if (nameInput) {
        nameInput.value = employee?.name || '';
    }

    if (nipInput) {
        nipInput.value = employee?.nip || '';
    }

    root.querySelectorAll('[data-employee-nip]').forEach((element) => {
        element.textContent = employee?.nip || '-';
    });

    root.querySelectorAll('[data-employee-position]').forEach((element) => {
        if ('value' in element) {
            element.value = employee?.position || '-';
        } else {
            element.textContent = employee?.position || '-';
        }
    });

    root.querySelectorAll('[data-employee-unit]').forEach((element) => {
        if ('value' in element) {
            element.value = employee?.unit || '-';
        } else {
            element.textContent = employee?.unit || '-';
        }
    });

    root.querySelectorAll('[data-employee-selected-name]').forEach((element) => {
        element.textContent = employee?.name || '';
    });

    selectedCard?.classList.toggle('d-none', !employee);
    compactSummary?.classList.toggle('d-none', !employee);
    clearButton?.classList.toggle('d-none', !employee);
    clientError?.classList.add('d-none');
    results?.classList.add('d-none');

    if (results) {
        results.replaceChildren();
    }

    idInput.dispatchEvent(new Event('change', { bubbles: true }));
};

const clearLookupSelection = (root, preserveQuery = false) => {
    const currentName = root
        .querySelector('.employee-lookup-name')
        ?.value || '';

    const currentNip = root
        .querySelector('.employee-lookup-nip')
        ?.value || '';

    setLookupSelection(root, null);

    if (preserveQuery) {
        const nameInput = root.querySelector('.employee-lookup-name');
        const nipInput = root.querySelector('.employee-lookup-nip');

        if (nameInput) {
            nameInput.value = currentName;
        }

        if (nipInput) {
            nipInput.value = currentNip;
        }
    }
};

const renderLookupResults = (root, employees) => {
    const results = root.querySelector('[data-employee-results]');

    if (!results) {
        return;
    }

    results.replaceChildren();

    if (!employees.length) {
        const empty = document.createElement('div');
        empty.className = 'employee-lookup-empty p-3';

        const message = document.createElement('p');
        message.className = 'mb-1 text-secondary';
        message.textContent =
            'Pegawai tidak ditemukan di Master Data Pegawai.';

        empty.append(message);

        if (
            root.dataset.allowQuickAdd === '1' &&
            quickAddModalEl
        ) {
            const addBtn = document.createElement('button');

            addBtn.type = 'button';
            addBtn.className =
                'btn btn-sm btn-primary mt-1 d-inline-flex align-items-center gap-1';

            addBtn.innerHTML =
                '<i class="bi bi-plus-lg" aria-hidden="true"></i>+ Tambah Pegawai Baru';

            addBtn.addEventListener('click', (event) => {
                event.stopPropagation();
                openQuickAddModal(root);
            });

            empty.append(addBtn);
        }

        results.append(empty);
        results.classList.remove('d-none');

        return;
    }

    employees.forEach((employee) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.className =
            'list-group-item list-group-item-action employee-lookup-result';

        button.setAttribute('role', 'option');

        const name = document.createElement('strong');
        name.textContent = employee.name;

        const detail = document.createElement('span');
        detail.textContent =
            `NIP ${employee.nip} · ${employee.position} · ${employee.unit}`;

        button.append(name, detail);

        button.addEventListener('click', () => {
            setLookupSelection(root, employee);
        });

        results.append(button);
    });

    results.classList.remove('d-none');
};

employeeLookups.forEach((root) => {
    const nameInput = root.querySelector('.employee-lookup-name');
    const nipInput = root.querySelector('.employee-lookup-nip');
    const clearButton = root.querySelector('[data-employee-clear]');
    const results = root.querySelector('[data-employee-results]');

    let timer = null;
    let requestController = null;

    const performSearch = (query) => {
        const term = query.trim();

        if (!term) {
            results?.classList.add('d-none');

            if (results) {
                results.replaceChildren();
            }

            return;
        }

        window.clearTimeout(timer);

        timer = window.setTimeout(async () => {
            requestController?.abort();
            requestController = new AbortController();

            try {
                const response = await fetch(
                    buildLookupUrl(root, term),
                    {
                        headers: {
                            Accept: 'application/json',
                        },
                        signal: requestController.signal,
                        credentials: 'same-origin',
                    }
                );

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const payload = await response.json();

                renderLookupResults(
                    root,
                    Array.isArray(payload.data) ? payload.data : []
                );
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.warn('Pencarian pegawai gagal.', error);

                if (results) {
                    results.replaceChildren();

                    const failed = document.createElement('div');
                    failed.className =
                        'employee-lookup-empty text-danger';

                    failed.textContent =
                        'Pencarian pegawai gagal. Silakan coba kembali.';

                    results.append(failed);
                    results.classList.remove('d-none');
                }
            }
        }, 220);
    };

    [nameInput, nipInput].filter(Boolean).forEach((input) => {
        input.addEventListener('input', () => {
            if (root.querySelector('[data-employee-id]')?.value) {
                clearLookupSelection(root, true);
            }

            performSearch(input.value);
        });

        input.addEventListener('focus', () => {
            if (
                input.value.trim() &&
                !root.querySelector('[data-employee-id]')?.value
            ) {
                performSearch(input.value);
            }
        });
    });

    clearButton?.addEventListener('click', () => {
        clearLookupSelection(root);
        nameInput?.focus();
    });

    document.addEventListener('click', (event) => {
        if (!root.contains(event.target)) {
            results?.classList.add('d-none');
        }
    });
});

// Validasi pemilihan pegawai pada form yang memerlukan employee lookup.
document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        let firstInvalid = null;

        form.querySelectorAll(
            '[data-employee-lookup][data-required="1"]'
        ).forEach((root) => {
            const selected = root.querySelector(
                '[data-employee-id]'
            )?.value;

            const clientError = root.querySelector(
                '[data-employee-client-error]'
            );

            if (!selected) {
                event.preventDefault();
                clientError?.classList.remove('d-none');

                firstInvalid ||= root.querySelector(
                    '.employee-lookup-name'
                );
            } else {
                clientError?.classList.add('d-none');
            }
        });

        firstInvalid?.focus();
    });
});