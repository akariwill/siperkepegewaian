<?php

namespace App\Http\Controllers;

use App\Enums\{LetterStatus, ProposalStatus, UserRole};
use App\Http\Requests\SaveLetterRequest;
use App\Models\{AuthorityAssignment, Letter, Proposal, ProposalType};
use App\Services\AuditService;
use App\Services\Letters\{DocxTemplate, DocxUpload, LetterData};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use RuntimeException;
use Throwable;

class LetterController extends Controller
{
    public function __construct(private AuditService $audit, private DocxTemplate $templates, private LetterData $data, private DocxUpload $validator) {}

    public function index(Request $request)
    {
        $request->validate(['q'=>'nullable|string|max:150','type'=>'nullable|integer','document_status'=>'nullable|in:none,draft,ready,final']);
        $q=Proposal::query()->with('employee','proposalType','letter')->whereHas('proposalType',fn($q)=>$q->where('requires_letter',true))
            ->where(fn($q)=>$q->whereIn('status',['disetujui','dalam_proses','diteruskan','menunggu_hasil'])->orWhere(fn($q)=>$q->where('status','selesai')->whereHas('letter',fn($q)=>$q->where('status','final'))))
            ->when($request->filled('q'),function($q) use($request){$s='%'.$request->input('q').'%';$q->where(fn($q)=>$q->where('reference_number','like',$s)->orWhereHas('employee',fn($q)=>$q->where('name','like',$s)->orWhere('nip','like',$s)));})
            ->when($request->filled('type'),fn($q)=>$q->where('proposal_type_id',$request->integer('type')))
            ->when($request->filled('document_status'),fn($q)=>$request->input('document_status')==='none'?$q->whereDoesntHave('letter'):$q->whereHas('letter',fn($q)=>$q->where('status',$request->input('document_status'))));
        return view('letters.index',['proposals'=>$q->latest('submitted_at')->paginate(20)->withQueryString(),'types'=>ProposalType::query()->where('requires_letter',true)->orderBy('name')->get()]);
    }

    public function edit(Request $request, Proposal $proposal)
    {
        $this->authorize('manageLetter',$proposal);
        $proposal->load('letter.latestVersion','letter.versions.uploader','employee.position','employee.workUnit','originWorkUnit','proposalType','documents','leaveRequest.leaveType','approvals');
        $choices=$this->templates->choices($proposal->proposalType->code);
        if (!$choices) return view('letters.legacy',['proposal'=>$proposal]);
        $latest=$proposal->letter?->latestVersion;
        $code=$request->query('template',$latest?->template_code ?? (count($choices)===1?array_key_first($choices):null));
        abort_if($code!==null && (!is_string($code)||!isset($choices[$code])),422,'Template tidak sesuai layanan.');
        $authorities=$this->data->authorities($proposal);
        $approval=$proposal->approvals->sortByDesc('id')->first();
        $preferredAuthority=$authorities->contains('id',$approval?->authority_assignment_id) ? $approval->authority_assignment_id : ($authorities->count()===1?$authorities->first()->id:null);
        $meta=$latest?->template_code===$code?($latest->metadata??[]):[];
        $suggestedSubject=$code?$this->data->suggestedSubject($proposal,$code):'';
        $labels=$code?$this->data->labels($code):LetterData::LABELS;
        $required=$code?$this->data->requiredFields($code):[];
        $manualFields=$code?$this->data->manualFields($code):[];
        return view('letters.form',[
            'proposal'=>$proposal,'choices'=>$choices,'code'=>$code,'template'=>$choices[$code]??null,
            'latest'=>$latest,'manualFields'=>$manualFields,'dateFields'=>LetterData::DATE_FIELDS,
            'authorities'=>$authorities,'assessments'=>$code==='PENILAIAN-KINERJA'?$this->data->assessments($proposal):collect(),
            'meta'=>$meta,'labels'=>$labels,'requiredFields'=>$required,'suggestedSubject'=>$suggestedSubject,
            'preferredAuthority'=>$preferredAuthority,'subjectConflict'=>$code && $proposal->letter && $this->data->subjectConflicts($code,$proposal->letter->subject ?? ''),
        ]);
    }

    private function locked(Proposal $proposal,string $ability): Proposal
    {
        $p=Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
        $this->authorize($ability,$p);
        return $p;
    }
    private function expected(?Letter $letter,Request $r): void
    {
        abort_unless((int)($letter?->latestVersion?->id??0)===$r->integer('version_id'),409,'Versi berubah. Muat ulang halaman.');
    }
    private function target(Proposal $p): string {return "letters/{$p->id}/".Str::uuid().'.docx';}
    private function version(Letter $l,string $kind,string $path,string $name,array $meta,string $code,string $templateHash,int $uid)
    {
        return $l->versions()->create(['version'=>(int)$l->versions()->max('version')+1,'kind'=>$kind,'path'=>$path,'original_name'=>$name,'sha256'=>hash_file('sha256',Storage::disk('local')->path($path)),'metadata'=>$meta,'template_code'=>$code,'template_hash'=>$templateHash,'uploaded_by'=>$uid]);
    }
    private function verifiedFile($v): string
    {
        $disk=Storage::disk('local');
        abort_unless($v && $disk->exists($v->path),404,'Dokumen tidak ditemukan.');
        $path=$disk->path($v->path);
        abort_unless(hash_equals($v->sha256,hash_file('sha256',$path)),409,'Integritas dokumen berubah.');
        return $path;
    }
    // Preserve legacy manual/PDF workflow for service codes not represented by the supplied templates.
    public function update(SaveLetterRequest $request,Proposal $proposal)
    {
        $this->authorize('manageLetter',$proposal);
        $stored=null;
        try { DB::transaction(function()use($request,$proposal,&$stored){
            $p=$this->locked($proposal,'manageLetter');
            abort_if($this->templates->choices($p->proposalType->code)||$p->letter?->latestVersion,422,'Gunakan generator DOCX.');
            $data=$request->safe()->except('final_document');$data['prepared_by']=$request->user()->id;
            if($request->hasFile('final_document')){$stored=$request->file('final_document')->store("letters/{$p->id}",'local');if(!$stored)throw new RuntimeException('Penyimpanan PDF gagal.');$data['final_file_path']=$stored;}
            $l=$p->letter()->updateOrCreate([],$data);$this->audit->record('letter.saved',$l);
        }); }catch(Throwable $e){if($stored)Storage::disk('local')->delete($stored);throw $e;}
        return redirect()->route('proposals.show',$proposal)->with('status','Surat hasil berhasil disimpan.');
    }
    public function generate(Request $request,Proposal $proposal)
    {
        $this->authorize('manageLetter',$proposal);
        $input=$request->validate(['template_code'=>'required|string|max:100','version_id'=>'nullable|integer|min:0','number'=>['nullable','string','max:100',Rule::unique('letters')->ignore($proposal->letter?->id)],'letter_date'=>'nullable|date_format:Y-m-d','subject'=>'required|string|max:255','authority_id'=>'required|integer','assessment_id'=>'nullable|integer','manual'=>'nullable|array','manual.*'=>'nullable|string|max:1000','source_note'=>'nullable|string|max:2000'], [], ['number'=>'nomor surat','letter_date'=>'tanggal surat','subject'=>'perihal surat','authority_id'=>'penandatangan','assessment_id'=>'rekaman penilaian','source_note'=>'rujukan data tambahan','manual'=>'data tambahan']);
        $stored=null;$tmp=null;
        try {DB::transaction(function()use($request,$proposal,$input,&$stored,&$tmp){
            $p=$this->locked($proposal,'manageLetter');$this->expected($p->letter,$request);$code=$input['template_code'];$meta=$this->data->build($p,$code,$input);
            if($p->letter && !$p->letter->latestVersion) $meta['legacy_letter_snapshot']=$p->letter->only(['number','letter_date','letter_type','subject','body','status','final_file_path','prepared_by']);
            if(array_filter($meta['manual'],fn($v)=>$v!=='')&&trim((string)$meta['source_note'])==='')throw ValidationException::withMessages(['source_note'=>'Cantumkan rujukan dokumen untuk data tambahan.']);
            $tmp=tempnam(sys_get_temp_dir(),'siper-docx-');if($tmp===false)throw new RuntimeException('File sementara gagal.');
            $this->templates->generate($code,$meta['values'],$tmp);$this->validator->inspect($tmp);
            $stored=$this->target($p);$stream=fopen($tmp,'rb');if(!$stream)throw new RuntimeException('Draft tidak dapat dibaca.');
            try{if(!Storage::disk('local')->put($stored,$stream))throw new RuntimeException('Penyimpanan draft gagal.');}finally{fclose($stream);}
            $l=$p->letter()->updateOrCreate([],['number'=>$input['number']??null,'letter_date'=>$input['letter_date']??null,'letter_type'=>$this->templates->catalog()[$code]['name'],'subject'=>$input['subject'],'body'=>$p->description??$p->subject,'status'=>LetterStatus::Draft,'prepared_by'=>$request->user()->id]);
            $v=$this->version($l,'generated',$stored,'draft-'.$code.'.docx',$meta,$code,hash_file('sha256',$this->templates->templatePath($code)),$request->user()->id);$this->audit->record('letter.docx.generated',$l,[],['version'=>$v->version,'template'=>$code]);
        });}catch(ValidationException|HttpExceptionInterface $e){if($stored)Storage::disk('local')->delete($stored);throw $e;}
        catch(Throwable $e){if($stored)Storage::disk('local')->delete($stored);report($e);return back()->withInput()->withErrors(['document'=>'Generator gagal. Periksa template, ekstensi PHP dan izin storage.']);}
        finally{if($tmp&&is_file($tmp))@unlink($tmp);}
        return redirect()->route('letters.edit',['proposal'=>$proposal,'template'=>$input['template_code']])->with('status','Draft berhasil dibuat. Lengkapi data yang masih kurang, lalu periksa dokumen Word sebelum mengirim ke pejabat.');
    }
    public function upload(Request $request,Proposal $proposal)
    {
        $this->authorize('manageLetter',$proposal);
        $request->validate(['version_id'=>'required|integer|min:1','document'=>['required','file','extensions:docx','mimetypes:application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip,application/octet-stream','max:10240']]);
        $file=$request->file('document');$stored=null;
        try{$this->validator->inspect($file->getRealPath());}catch(Throwable $e){return back()->withErrors(['document'=>'Unggahan ditolak: '.$e->getMessage()]);}
        try{DB::transaction(function()use($request,$proposal,$file,&$stored){
            $p=$this->locked($proposal,'manageLetter');$l=$p->letter;$this->expected($l,$request);$v=$l?->latestVersion;abort_unless($v&&$v->kind!=='final',422,'Buat draft terlebih dahulu.');
            $this->validator->inspect($file->getRealPath(),array_intersect_key($v->metadata['values'],array_flip(['employee_name','employee_nip','proposal_reference_number','signer_name','signer_nip','signer_position','signer_capacity','letter_number','letter_date','letter_subject'])));
            $stored=$this->target($p);if(!Storage::disk('local')->putFileAs(dirname($stored),$file,basename($stored)))throw new RuntimeException('Penyimpanan gagal.');
            $name=Str::limit(basename(str_replace('\\','/',$file->getClientOriginalName())),180,'');
            $new=$this->version($l,'edited',$stored,$name,$v->metadata,$v->template_code,$v->template_hash,$request->user()->id);$l->update(['status'=>LetterStatus::Draft,'prepared_by'=>$request->user()->id]);$this->audit->record('letter.docx.uploaded',$l,[],['version'=>$new->version]);
        });}catch(HttpExceptionInterface $e){if($stored)Storage::disk('local')->delete($stored);throw $e;}catch(RuntimeException $e){if($stored)Storage::disk('local')->delete($stored);report($e);return back()->withErrors(['document'=>str_starts_with($e->getMessage(),'Identitas surat tidak sesuai:')?$e->getMessage():'Unggahan tidak dapat diproses.']);}catch(Throwable $e){if($stored)Storage::disk('local')->delete($stored);report($e);return back()->withErrors(['document'=>'Unggahan gagal disimpan.']);}
        return back()->with('status','Versi hasil edit tersimpan.');
    }
    public function attachPdf(Request $request, Proposal $proposal)
    {
        $this->authorize('manageLetter',$proposal);
        $request->validate(['version_id'=>'required|integer|min:1','pdf'=>['required','file','extensions:pdf','mimes:pdf','max:5120']]);
        $stored=null;
        try { DB::transaction(function()use($request,$proposal,&$stored){
            $p=$this->locked($proposal,'manageLetter');$l=$p->letter;$this->expected($l,$request);$v=$l?->latestVersion;abort_unless($v,422,'Buat draft DOCX terlebih dahulu.');
            $stored=$request->file('pdf')->store("letters/{$p->id}",'local');if(!$stored)throw new RuntimeException('Penyimpanan PDF gagal.');
            $pdf=$this->version($l,'pdf',$stored,'lampiran-pdf.pdf',['docx_version_id'=>$v->id],$v->template_code,$v->template_hash,$request->user()->id);
            $old=$l->final_file_path;$l->update(['final_file_path'=>$stored]);$this->audit->record('letter.pdf.attached',$l,['previous_pdf_path'=>$old],['version'=>$pdf->version]);
        }); } catch(HttpExceptionInterface $e){if($stored)Storage::disk('local')->delete($stored);throw $e;}catch(Throwable $e){if($stored)Storage::disk('local')->delete($stored);report($e);return back()->withErrors(['pdf'=>'PDF gagal disimpan.']);}
        return back()->with('status','PDF terpisah tersimpan; keabsahan TTE tidak diperiksa oleh sistem.');
    }
    public function ready(Request $request,Proposal $proposal)
    {
        $this->authorize('manageLetter',$proposal);$request->validate(['version_id'=>'required|integer|min:1','reviewed'=>'accepted']);
        DB::transaction(function()use($request,$proposal){$p=$this->locked($proposal,'manageLetter');$l=$p->letter;$this->expected($l,$request);$v=$l?->latestVersion;
            abort_unless($v&&empty($v->metadata['missing']),422,'Data wajib masih kurang. Lengkapi dan buat ulang draft.');
            abort_if($this->data->subjectConflicts($v->template_code,$v->metadata['values']['letter_subject']??''),422,'Perihal surat tidak sesuai jenis layanan. Buat ulang draft.');
            abort_unless($this->data->authorities($p)->contains('id',$v->metadata['authority_id']),422,'Kewenangan berubah. Buat ulang draft.');
            $this->verifiedFile($v);$l->update(['status'=>LetterStatus::Ready]);$this->audit->record('letter.docx.ready',$l,[],['version'=>$v->version]);});
        return redirect()->route('proposals.show',$proposal)->with('status','Surat siap diperiksa pejabat berwenang.');
    }
    public function finalize(Request $request,Proposal $proposal)
    {
        $this->authorize('finalizeLetter',$proposal);$stored=null;
        try{DB::transaction(function()use($request,$proposal,&$stored){
            $p=$this->locked($proposal,'finalizeLetter');$l=$p->letter;abort_unless($l&&$l->status===LetterStatus::Ready,422,'Surat harus siap difinalisasi.');$v=$l->latestVersion;
            if($v){$request->validate(['version_id'=>'required|integer|min:1','reviewed'=>'accepted']);$this->expected($l,$request);abort_unless(empty($v->metadata['missing']),422,'Data belum lengkap.');abort_if($this->data->subjectConflicts($v->template_code,$v->metadata['values']['letter_subject']??''),422,'Perihal surat tidak sesuai jenis layanan. Buat ulang draft.');}
            $authority=AuthorityAssignment::query()->where('user_id',$request->user()->id)->where('is_active',true)->whereDate('starts_at','<=',today())->where(fn($q)=>$q->whereNull('ends_at')->orWhereDate('ends_at','>=',today()))->where(fn($q)=>$q->whereNull('proposal_type_id')->orWhere('proposal_type_id',$p->proposal_type_id))->when($v,fn($q)=>$q->whereKey($v->metadata['authority_id']))->first();
            abort_unless($authority,403,'Kewenangan tidak aktif atau berbeda dari penandatangan draft.');$request->user()->loadMissing('employee.position');$se=$request->user()->employee;
            if($v){$values=$v->metadata['values'];abort_unless($values['signer_name']===($se?->name??$request->user()->name)&&$values['signer_position']===$se?->position?->name&&$values['signer_nip']===$se?->nip&&$values['signer_capacity']===$authority->capacity&&($v->metadata['signer_legal_basis']??null)===$authority->legal_basis,409,'Data penandatangan berubah. Buat ulang draft.');$this->verifiedFile($v);$stored=$this->target($p);if(!Storage::disk('local')->copy($v->path,$stored))throw new RuntimeException('Penyimpanan final gagal.');$this->version($l,'final',$stored,'surat-final.docx',$v->metadata,$v->template_code,$v->template_hash,$request->user()->id);}
            $l->update(['status'=>LetterStatus::Final,'finalized_by'=>$request->user()->id,'authority_assignment_id'=>$authority->id,'signer_name'=>$se?->name??$request->user()->name,'signer_position'=>$se?->position?->name,'signer_capacity'=>$authority->capacity,'signer_legal_basis'=>$authority->legal_basis,'finalized_at'=>now()]);$this->audit->record('letter.finalized',$l,[],['version'=>$v?->version]);
        });}catch(Throwable $e){if($stored)Storage::disk('local')->delete($stored);throw $e;}
        return back()->with('status','Surat telah difinalisasi secara administratif.');
    }
    private function canReadVersions(Proposal $p): void
    {
        $this->authorize('view',$p);abort_unless($p->letter,404);if(auth()->user()->hasRole(UserRole::Pegawai))abort_unless($p->letter->status===LetterStatus::Final,403,'Draft belum dapat diakses pegawai.');
    }
    public function print(Proposal $proposal)
    {
        $this->authorize('view',$proposal);abort_unless($proposal->letter,404);
        if($proposal->letter->latestVersion){$this->canReadVersions($proposal);$proposal->load('letter.versions.uploader','letter.latestVersion','employee','proposalType');return view('letters.document',['proposal'=>$proposal,'latest'=>$proposal->letter->latestVersion,'labels'=>$this->data->labels($proposal->letter->latestVersion->template_code),'preview'=>$this->validator->inspect($this->verifiedFile($proposal->letter->latestVersion))]);}
        return view('letters.print',['proposal'=>$proposal->load('letter.finalizer','employee.position','employee.workUnit')]);
    }
    public function versionDownload(Proposal $proposal,int $version)
    {
        $this->canReadVersions($proposal);$v=$proposal->letter->versions()->whereKey($version)->firstOrFail();if(auth()->user()->hasRole(UserRole::Pegawai))abort_unless($v->kind==='final',403);$this->verifiedFile($v);$this->audit->record('letter.docx.downloaded',$proposal->letter,[],['version'=>$v->version]);return Storage::disk('local')->download($v->path,'surat-'.Str::slug($proposal->reference_number).'-v'.$v->version.($v->kind==='pdf'?'.pdf':'.docx'),['Content-Type'=>$v->kind==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.wordprocessingml.document','X-Content-Type-Options'=>'nosniff']);
    }
    public function download(Proposal $proposal)
    {
        $this->authorize('view',$proposal);if($proposal->letter?->latestVersion)$this->canReadVersions($proposal);$path=$proposal->letter?->final_file_path;abort_unless($path&&Storage::disk('local')->exists($path),404);$this->audit->record('letter.downloaded',$proposal->letter);return Storage::disk('local')->download($path,'surat-'.Str::slug($proposal->reference_number).'.pdf');
    }
}
