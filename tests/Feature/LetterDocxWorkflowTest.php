<?php
namespace Tests\Feature;

use App\Enums\{LetterStatus, ProposalStatus, UserRole};
use App\Models\{AuthorityAssignment, Employee, Proposal, ProposalType, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterDocxWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_document_review_upload_and_finalization_are_scoped(): void
    {
        Storage::fake('local');
        $employee=Employee::factory()->create();
        $owner=User::factory()->withRole(UserRole::Pegawai)->create(['employee_id'=>$employee->id]);
        $other=User::factory()->withRole(UserRole::Pegawai)->create(['employee_id'=>Employee::factory()->create()->id]);
        $admin=User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $official=User::factory()->withRole(UserRole::PejabatBerwenang)->create(['employee_id'=>Employee::factory()->create()->id]);
        $type=ProposalType::factory()->create(['code'=>'KP','requires_letter'=>true]);
        $a=AuthorityAssignment::create(['user_id'=>$official->id,'proposal_type_id'=>$type->id,'capacity'=>'Pejabat Uji','starts_at'=>today(),'is_active'=>true]);
        $p=Proposal::factory()->create(['employee_id'=>$employee->id,'origin_work_unit_id'=>$employee->work_unit_id,'proposal_type_id'=>$type->id,'status'=>ProposalStatus::Approved,'created_by'=>$owner->id]);
        $input=['template_code'=>'KP','number'=>'UJI-01','letter_date'=>'2026-12-01','subject'=>'Uji','authority_id'=>$a->id,'version_id'=>0,'source_note'=>'Dokumen fiktif','manual'=>['recipient_name'=>'Penerima Uji','recipient_institution'=>'Instansi Uji','proposed_rank'=>'III.b','promotion_type'=>'Reguler','proposed_effective_date'=>'2027-01-01']];
        $this->actingAs($other)->post(route('letters.generate',$p),$input)->assertForbidden();
        $this->actingAs($admin)->post(route('letters.generate',$p),array_replace($input,['template_code'=>'KGB']))->assertSessionHasErrors('template_code');
        $this->actingAs($admin)->post(route('letters.generate',$p),$input)->assertSessionHasNoErrors()->assertRedirect();
        $v=$p->fresh()->letter->latestVersion;
        $this->assertSame('generated',$v->kind);$this->assertSame($employee->nip,$v->metadata['values']['employee_nip']);
        $this->assertSame([], $v->metadata['missing']);
        $this->actingAs($owner)->get(route('letters.versions.download',[$p,$v->id]))->assertForbidden();
        $this->actingAs($other)->get(route('letters.versions.download',[$p,$v->id]))->assertForbidden();
        $this->actingAs($admin)->post(route('letters.upload',$p),['version_id'=>$v->id,'document'=>UploadedFile::fake()->create('bad.pdf',1,'application/pdf')])->assertSessionHasErrors('document');
        $upload=UploadedFile::fake()->createWithContent('revisi.docx',Storage::disk('local')->get($v->path));
        $this->actingAs($admin)->post(route('letters.upload',$p),['version_id'=>$v->id,'document'=>$upload])->assertSessionHasNoErrors()->assertRedirect();
        $new=$p->fresh()->letter->latestVersion;$this->assertSame('edited',$new->kind);
        $this->actingAs($admin)->post(route('letters.ready',$p),['version_id'=>$v->id,'reviewed'=>1])->assertStatus(409);
        $this->actingAs($admin)->post(route('letters.ready',$p),['version_id'=>$new->id,'reviewed'=>1])->assertRedirect();
        $this->actingAs($official)->post(route('letters.finalize',$p),['version_id'=>$new->id,'reviewed'=>1])->assertRedirect();
        $l=$p->fresh()->letter;$this->assertSame(LetterStatus::Final,$l->status);$this->assertCount(3,$l->versions);$this->assertSame('final',$l->latestVersion->kind);
        $this->actingAs($admin)->get(route('letters.edit',$p))->assertForbidden();
        $this->actingAs($owner)->get(route('letters.versions.download',[$p,$l->latestVersion->id]))->assertOk();
        $this->actingAs($other)->get(route('letters.versions.download',[$p,$l->latestVersion->id]))->assertForbidden();
    }
}
