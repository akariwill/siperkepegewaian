<?php

namespace Tests\Feature;

use App\Models\{Employee,Position,User,WorkUnit};
use App\Services\DpuprRosterImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DpuprRosterImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_and_repeat_import_preserve_accounts_and_correct_roster(): void
    {
        $data = json_decode(file_get_contents(database_path('data/dpupr-roster.json')),true);
        $row = collect($data['employees'])->firstWhere('position_code','KUPTD-PAL');
        $old = Employee::factory()->create(['nip'=>$row['nip'],'rank'=>'Uji','is_active'=>true]);
        $existing = User::factory()->create(['employee_id'=>$old->id,'role'=>'pegawai']);
        $hash = $existing->getRawOriginal('password');
        $service = app(DpuprRosterImport::class);
        $preview = $service->run(false,false);
        $this->assertSame(55,$preview['counts']['pegawai_baru']);
        $this->assertSame(1,Employee::count());
        $this->assertSame(1,User::count());
        $first = $service->run(true,false);
        $this->assertSame(56,Employee::count());
        $this->assertSame(56,User::count());
        $this->assertSame(55,$first['counts']['akun_baru']);
        $this->assertSame($old->id,Employee::where('nip',$row['nip'])->value('id'));
        $this->assertSame('KUPTD-PAL',$old->fresh()->position->code);
        $this->assertSame('UPTD-PAL',$old->fresh()->workUnit->code);
        $this->assertSame($hash,$existing->fresh()->getRawOriginal('password'));
        $this->assertSame(55,User::where('email','like','%@siper.invalid')->where('is_active',false)->count());
        $second = $service->run(true,false);
        $this->assertSame(0,$second['counts']['akun_baru']);
        $this->assertSame(0,$second['counts']['pegawai_baru']);
        $this->assertSame(0,$second['counts']['pegawai_diperbarui']);
    }
}
