<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmployeeBulkImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private WorkUnit $unit;
    private Position $position;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $this->unit = WorkUnit::factory()->create(['name' => 'Sekretariat', 'code' => 'SEK', 'is_active' => true]);
        $this->position = Position::factory()->create(['name' => 'Analis Kepegawaian', 'code' => 'AK', 'is_active' => true]);
    }

    public function test_valid_import_previews_then_imports_all_rows_and_writes_audit_log(): void
    {
        $response = $this->preview([
            ['198801012020121001', 'Budi Santoso', 'Penata / III.c', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
            ['198901012020121002', 'Siti Rahma', 'Penata Muda / III.a', 'AK', 'SEK', 'PPPK'],
        ]);

        $response->assertOk()->assertViewHas('preview', fn ($preview) => $preview['summary']['can_import'] === true && $preview['summary']['valid'] === 2);
        $token = $response->viewData('preview')['token'];

        $confirm = $this->actingAs($this->admin)->post(route('master.employees.import.confirm'), ['token' => $token]);
        $confirm->assertOk()->assertViewHas('result', fn ($result) => $result['successful'] === 2 && $result['failed'] === 0 && $result['duplicate'] === 0);

        $this->assertDatabaseHas('employees', ['nip' => '198801012020121001', 'name' => 'Budi Santoso', 'work_unit_id' => $this->unit->id, 'position_id' => $this->position->id]);
        $this->assertDatabaseHas('employees', ['nip' => '198901012020121002', 'name' => 'Siti Rahma']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $this->admin->id, 'action' => 'employee.import.completed']);
    }

    public function test_existing_nip_is_marked_duplicate_and_nothing_is_imported(): void
    {
        Employee::factory()->create(['nip' => '198801012020121001']);
        $response = $this->preview([
            ['198801012020121001', 'Nama Baru', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
        ]);
        $preview = $response->viewData('preview');
        $this->assertFalse($preview['summary']['can_import']);
        $this->assertSame(1, $preview['summary']['duplicate']);
        $this->assertTrue($preview['rows'][0]['duplicate']);
        $this->assertSame(1, Employee::query()->count());
    }

    public function test_missing_nip_and_missing_name_are_reported_per_row(): void
    {
        $response = $this->preview([
            ['', 'Budi Santoso', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
            ['198901012020121002', '', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
        ]);
        $preview = $response->viewData('preview');
        $this->assertSame(2, $preview['summary']['failed']);
        $this->assertStringContainsString('NIP wajib', implode(' ', $preview['rows'][0]['errors']));
        $this->assertStringContainsString('Nama wajib', implode(' ', $preview['rows'][1]['errors']));
    }

    public function test_invalid_unit_and_position_are_reported(): void
    {
        $response = $this->preview([
            ['198801012020121001', 'Budi Santoso', '', 'Jabatan Tidak Ada', 'Unit Tidak Ada', 'PNS'],
        ]);
        $errors = implode(' ', $response->viewData('preview')['rows'][0]['errors']);
        $this->assertStringContainsString('Unit Kerja tidak ditemukan', $errors);
        $this->assertStringContainsString('Jabatan tidak ditemukan', $errors);
    }

    public function test_mixed_valid_invalid_file_cannot_be_partially_imported(): void
    {
        $response = $this->preview([
            ['198801012020121001', 'Budi Santoso', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
            ['198901012020121002', 'Siti Rahma', '', 'Jabatan Salah', 'Sekretariat', 'PNS'],
        ]);
        $preview = $response->viewData('preview');
        $this->assertSame(1, $preview['summary']['valid']);
        $this->assertSame(1, $preview['summary']['failed']);
        $this->assertFalse($preview['summary']['can_import']);

        $this->actingAs($this->admin)->post(route('master.employees.import.confirm'), ['token' => $preview['token']])->assertOk();
        $this->assertDatabaseMissing('employees', ['nip' => '198801012020121001']);
        $this->assertDatabaseMissing('employees', ['nip' => '198901012020121002']);
    }

    public function test_duplicate_nip_inside_same_file_blocks_entire_import(): void
    {
        $response = $this->preview([
            ['198801012020121001', 'Budi Santoso', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
            ['198801012020121001', 'Budi Santoso Dua', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
        ]);
        $preview = $response->viewData('preview');
        $this->assertSame(2, $preview['summary']['duplicate']);
        $this->assertFalse($preview['summary']['can_import']);
    }

    public function test_cancel_import_creates_no_employee_and_is_audited(): void
    {
        $response = $this->preview([
            ['198801012020121001', 'Budi Santoso', '', 'Analis Kepegawaian', 'Sekretariat', 'PNS'],
        ]);
        $token = $response->viewData('preview')['token'];
        $this->actingAs($this->admin)->post(route('master.employees.import.cancel'), ['token' => $token])
            ->assertRedirect(route('master.employees.index'));
        $this->assertDatabaseMissing('employees', ['nip' => '198801012020121001']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $this->admin->id, 'action' => 'employee.import.cancelled']);
    }

    public function test_non_hr_admin_cannot_access_employee_import(): void
    {
        $employee = User::factory()->withRole(UserRole::Pegawai)->create();
        $this->actingAs($employee)->get(route('master.employees.import.index'))->assertForbidden();
    }

    private function preview(array $rows)
    {
        $csv = "NIP,Nama,Pangkat/Golongan,Jabatan,Unit Kerja,Status Kepegawaian\n";
        foreach ($rows as $row) {
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, $row); rewind($handle); $csv .= stream_get_contents($handle); fclose($handle);
        }
        $file = UploadedFile::fake()->createWithContent('pegawai.csv', $csv);
        return $this->actingAs($this->admin)->post(route('master.employees.import.preview'), ['file' => $file]);
    }
}
