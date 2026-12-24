<?php

namespace App\Services\Letters;

use App\Enums\ApprovalDecision;
use App\Enums\UserRole;
use App\Models\AuthorityAssignment;
use App\Models\Proposal;
use Illuminate\Validation\ValidationException;

class LetterData
{
    public const RECIPIENT = ['recipient_name', 'recipient_position', 'recipient_institution', 'recipient_address'];
    public const REQUIRED_COMMON = ['employee_name','employee_nip','employee_employment_status','employee_position','proposal_origin_work_unit_name','letter_number','letter_date','letter_subject','recipient_name','recipient_institution','signer_name','signer_position','signer_capacity','signer_nip'];
    public const REQUIRED_SPECIFIC = [
        'KP'=>['proposed_rank','promotion_type','proposed_effective_date'],
        'KGB'=>['last_kgb_tmt','last_basic_salary','masa_kerja_golongan','proposed_kgb_tmt'],
        'MUTASI'=>['mutation_type','destination_unit_name','destination_position_name','mutation_effective_date'],
        'JABATAN'=>['position_action','proposed_position_name','proposed_work_unit_name','position_effective_date'],
        'GELAR'=>['education_level','academic_title','institution_name','study_program','diploma_number','graduation_date'],
        'TUGAS-BELAJAR'=>['study_institution','study_program','study_level','study_start_date','study_end_date','study_funding_source'],
        'IZIN-BELAJAR'=>['study_institution','study_program','study_level','study_schedule','study_start_date','study_end_date'],
        'CUTI'=>['leave_type_name','leave_start_date','leave_end_date','leave_duration_days','leave_reason','approval_decision','approval_official_name','approval_official_position','approval_capacity','approval_decided_at'],
        'PENILAIAN-KINERJA'=>['assessment_year','assessment_date','assessor_name','assessment_score','assessment_predicate','assessment_status'],
        'PENSIUN'=>['retirement_type','retirement_tmt','retirement_basis'],
        'PENGHARGAAN'=>['award_type','achievement_description','achievement_period','award_basis'],
        'PERUBAHAN-DATA'=>['updated_data_element','existing_data_value','corrected_data_value','correction_reason','data_reference_document'],
        'LAINNYA'=>['proposal_subject','other_service_category','request_detail','expected_action'],
    ];
    public const DATE_FIELDS = ['proposed_effective_date','last_kgb_tmt','proposed_kgb_tmt','mutation_effective_date','position_effective_date','graduation_date','study_start_date','study_end_date','retirement_tmt'];
    public const LABELS = [
        'recipient_name'=>'Nama penerima surat', 'recipient_position'=>'Jabatan penerima',
        'recipient_institution'=>'Instansi / unit kerja penerima', 'recipient_address'=>'Alamat tujuan',
        'letter_number'=>'Nomor surat', 'letter_date'=>'Tanggal surat', 'letter_subject'=>'Perihal surat',
        'employee_name'=>'Nama pegawai', 'employee_nip'=>'NIP pegawai', 'employee_employment_status'=>'Status kepegawaian',
        'employee_rank'=>'Pangkat / golongan', 'employee_position'=>'Jabatan pegawai', 'employee_work_unit'=>'Unit kerja pegawai',
        'proposal_origin_work_unit_name'=>'Unit kerja asal pengajuan', 'proposal_reference_number'=>'Nomor pengajuan',
        'proposal_subject'=>'Subjek pengajuan', 'proposal_description'=>'Uraian pengajuan',
        'signer_name'=>'Nama penandatangan', 'signer_position'=>'Jabatan penandatangan', 'signer_capacity'=>'Kapasitas kewenangan', 'signer_nip'=>'NIP penandatangan',
        'approval_decision'=>'Keputusan persetujuan', 'approval_official_name'=>'Nama pejabat pemberi persetujuan', 'approval_official_position'=>'Jabatan pejabat pemberi persetujuan', 'approval_capacity'=>'Kapasitas pejabat pemberi persetujuan', 'approval_decided_at'=>'Tanggal persetujuan',
        'supporting_documents_count'=>'Jumlah dokumen pendukung', 'supporting_documents_summary'=>'Daftar dokumen pendukung',
    ];

    public function labels(string $code): array
    {
        return array_replace(self::LABELS, $this->templates->catalog()[$code]['labels'] ?? []);
    }

    public function requiredFields(string $code): array
    {
        return array_values(array_intersect($this->templates->catalog()[$code]['tokens'], array_merge(self::REQUIRED_COMMON, self::REQUIRED_SPECIFIC[$code])));
    }

    public function suggestedSubject(Proposal $proposal, string $code): string
    {
        if ($code === 'CUTI') return 'Persetujuan '.($proposal->leaveRequest?->leaveType?->name ?: 'Cuti');
        return match ($code) {
            'TUGAS-BELAJAR'=>'Usulan Tugas Belajar', 'IZIN-BELAJAR'=>'Usulan Izin Belajar',
            'LAINNYA'=>$proposal->subject,
            default=>'Usulan '.$this->templates->catalog()[$code]['name'],
        };
    }

    /** Detect only unambiguous subjects that name another known service. Custom subjects remain allowed. */
    public function subjectConflicts(string $code, string $subject): bool
    {
        $subject = strtolower(trim($subject));
        foreach ($this->templates->catalog() as $other => $item) {
            if ($other === $code) continue;
            $name = strtolower($item['name']);
            if (in_array($subject, [$name, 'surat '.$name, 'usulan '.$name, 'surat usulan '.$name, 'persetujuan '.$name, 'surat persetujuan '.$name], true)) return true;
        }
        return false;
    }

    public function __construct(private DocxTemplate $templates) {}

    public function authorities(Proposal $proposal)
    {
        return AuthorityAssignment::query()->with('user.employee.position')->where('is_active', true)
            ->whereDate('starts_at', '<=', today())->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at','>=',today()))
            ->where(fn ($q) => $q->whereNull('proposal_type_id')->orWhere('proposal_type_id',$proposal->proposal_type_id))
            ->whereHas('user', fn ($q) => $q->where('is_active',true)->where('role',UserRole::PejabatBerwenang->value))
            ->orderBy('id')->get();
    }
    public function assessments(Proposal $proposal)
    {
        return $proposal->employee->performanceAssessments()->with('assessor')->where('status','verified')->orderByDesc('assessment_year')->get();
    }
    public function manualFields(string $code): array
    {
        $item = $this->templates->catalog()[$code];
        $specific = in_array($code, ['CUTI','PENILAIAN-KINERJA'], true) ? [] : array_diff($item['specific'], ['proposal_subject','request_background','request_detail','employee_rank','employee_position','employee_work_unit']);
        return array_values(array_intersect($item['tokens'], array_merge(self::RECIPIENT, $specific)));
    }
    public function date($date): string
    {
        return $date ? \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('j F Y') : '';
    }
    public function build(Proposal $p, string $code, array $input): array
    {
        $item = $this->templates->choices($p->proposalType->code)[$code] ?? throw ValidationException::withMessages(['template_code'=>'Template tidak sesuai kode layanan.']);
        if ($this->subjectConflicts($code,$input['subject'])) throw ValidationException::withMessages(['subject'=>'Perihal surat menunjukkan layanan lain. Gunakan perihal yang sesuai dengan jenis surat.']);
        $p->loadMissing('employee.position','employee.workUnit','originWorkUnit','documents','leaveRequest.leaveType','approvals');
        $e = $p->employee;
        $authority = $this->authorities($p)->firstWhere('id', (int)($input['authority_id'] ?? 0));
        if (!$authority) throw ValidationException::withMessages(['authority_id'=>'Pilih penandatangan dengan kewenangan aktif untuk layanan ini.']);
        $signer = $authority->user;
        $se = $signer->employee;
        $a = $p->approvals->sortByDesc('id')->first();
        $l = $p->leaveRequest;
        $v = [
            'employee_name'=>$e->name,'employee_nip'=>$e->nip,'employee_employment_status'=>$e->employment_status?->label(),
            'employee_rank'=>$e->rank,'employee_position'=>$e->position?->name,'employee_work_unit'=>$e->workUnit?->name,
            'proposal_origin_work_unit_name'=>$p->originWorkUnit?->name,'proposal_reference_number'=>$p->reference_number,
            'proposal_subject'=>$p->subject,'proposal_description'=>$p->description,
            'request_background'=>'','request_detail'=>$p->description,
            'supporting_documents_count'=>$p->documents->count(),
            'supporting_documents_summary'=>$p->documents->map(fn($d)=>($d->label ?: $d->original_name).' ('.$d->verification_status->label().')')->implode('; '),
            'letter_number'=>$input['number'] ?? null,'letter_date'=>$this->date($input['letter_date'] ?? null),'letter_subject'=>$input['subject'],
            'signer_name'=>$se?->name ?? $signer->name,'signer_position'=>$se?->position?->name,'signer_nip'=>$se?->nip,'signer_capacity'=>$authority->capacity,
            'approval_decision'=>$a?->decision?->label(),'approval_official_name'=>$a?->official_name,'approval_official_position'=>$a?->official_position,'approval_capacity'=>$a?->capacity,'approval_decided_at'=>$this->date($a?->decided_at),
            'leave_type_name'=>$l?->leaveType?->name,'leave_start_date'=>$this->date($l?->start_date),'leave_end_date'=>$this->date($l?->end_date),'leave_duration_days'=>$l?->duration_days,'leave_reason'=>$l?->reason,'leave_address_during_leave'=>$l?->address_during_leave,
        ];
        if ($code === 'CUTI' && $a?->decision !== ApprovalDecision::Approved) $v['approval_decision'] = null;
        $assessment = null;
        if ($code === 'PENILAIAN-KINERJA') {
            $assessment = $this->assessments($p)->firstWhere('id',(int)($input['assessment_id'] ?? 0));
            if (!$assessment) throw ValidationException::withMessages(['assessment_id'=>'Pilih penilaian terverifikasi milik pegawai pengajuan ini.']);
            $v += ['assessment_year'=>$assessment->assessment_year,'assessment_date'=>$this->date($assessment->assessment_date),'assessor_name'=>$assessment->assessor_name ?: $assessment->assessor?->name,'assessment_score'=>number_format((float)$assessment->score,2,',','.'),'assessment_predicate'=>$assessment->predicate,'assessment_status'=>'Terverifikasi'];
            // Assessment snapshots describe the assessment, not necessarily the proposal date.
        }
        $manual = [];
        foreach ($this->manualFields($code) as $key) {
            $raw = trim((string)($input['manual'][$key] ?? ''));
            if ($raw !== '' && in_array($key,self::DATE_FIELDS,true)) {
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
                if (!$d || $d->format('Y-m-d') !== $raw) throw ValidationException::withMessages(['manual.'.$key=>'Tanggal tidak valid.']);
                $v[$key]=$this->date($raw);
            } elseif ($raw !== '' && $key === 'last_basic_salary') {
                if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/',$raw)) throw ValidationException::withMessages(['manual.'.$key=>'Masukkan nominal angka tanpa pemisah ribuan.']);
                $v[$key]='Rp '.number_format((float)$raw,2,',','.');
            } else $v[$key]=$raw;
            $manual[$key]=$raw;
        }
        $values=[];
        foreach ($item['tokens'] as $key) $values[$key]=$v[$key] ?? '';
        $required=$this->requiredFields($code);
        $missing=array_values(array_filter($required,fn($key)=>trim((string)$values[$key])==='' || trim((string)$values[$key])==='—'));
        return ['values'=>$values,'missing'=>$missing,'manual'=>$manual,'source_note'=>$input['source_note'] ?? null,'authority_id'=>$authority->id,'signer_user_id'=>$signer->id,'signer_legal_basis'=>$authority->legal_basis,'assessment_id'=>$assessment?->id];
    }
}
