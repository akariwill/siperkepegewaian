<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Offline, repeatable roster import. No existing accounts or workflow grants are changed. */
class DpuprRosterImport
{
    public function run(bool $apply, bool $testAccounts): array
    {
        if ($testAccounts && !app()->environment('local')) {
            throw new RuntimeException('Akun uji hanya boleh dibuat pada APP_ENV=local.');
        }
        $data = json_decode(file_get_contents(database_path('data/dpupr-roster.json')), true, 512, JSON_THROW_ON_ERROR);
        $nips = array_column($data['employees'], 'nip');
        if (count($nips) !== count(array_unique($nips))) throw new RuntimeException('NIP duplikat pada paket.');
        $counts = ['pegawai_baru'=>0,'pegawai_diperbarui'=>0,'pegawai_tetap'=>0,'unit_baru'=>0,'jabatan_baru'=>0,'akun_baru'=>0,'akun_lama_dipertahankan'=>0,'pegawai_nonaktif_dilewati'=>0];
        $credentials = []; $file = null;
        try {
            return DB::transaction(function () use ($data, $apply, $testAccounts, &$counts, &$credentials, &$file) {
                $unitIds = []; $positionIds = [];
                foreach ($data['units'] as $u) {
                    $row = WorkUnit::query()->where('code', $u['code'])->first();
                    if (!$row) {
                        $counts['unit_baru']++;
                        if ($apply) $row = WorkUnit::query()->create(['code'=>$u['code'],'name'=>$u['name'],'type'=>$u['type'],'parent_id'=>$u['parent_code'] ? $unitIds[$u['parent_code']] : null,'is_active'=>true]);
                    }
                    $unitIds[$u['code']] = $row?->id;
                }
                foreach ($data['positions'] as $p) {
                    $row = Position::query()->where('code', $p['code'])->first();
                    if (!$row) {
                        $counts['jabatan_baru']++;
                        if ($apply) $row = Position::query()->create($p + ['is_active'=>true]);
                    }
                    $positionIds[$p['code']] = $row?->id;
                }
                $alternate = array_column($data['alternate_positions'], 'position_code', 'nip');
                foreach ($data['employees'] as $e) {
                    $employee = Employee::query()->where('nip', $e['nip'])->first();
                    $posId = $positionIds[$e['position_code']];
                    // If the existing primary role is one of the two roles actually listed, preserve that choice.
                    if ($employee && isset($alternate[$e['nip']]) && ($positionIds[$alternate[$e['nip']]] ?? null) !== null && $employee->position_id === $positionIds[$alternate[$e['nip']]]) $posId = $employee->position_id;
                    $values = ['name'=>$e['name'],'rank'=>$e['rank'],'position_id'=>$posId,'work_unit_id'=>$unitIds[$e['unit_code']]];
                    if (!$employee) {
                        $counts['pegawai_baru']++;
                        if ($apply) $employee = Employee::query()->create($values + ['nip'=>$e['nip'],'employment_status'=>'pns','is_active'=>true]);
                    } else {
                        $employee->fill($values);
                        if ($employee->isDirty()) { $counts['pegawai_diperbarui']++; if ($apply) $employee->save(); }
                        else $counts['pegawai_tetap']++;
                    }
                    if ($employee && !$employee->is_active) { $counts['pegawai_nonaktif_dilewati']++; continue; }
                    if ($employee && User::query()->where('employee_id',$employee->id)->exists()) { $counts['akun_lama_dipertahankan']++; continue; }
                    $email = 'pegawai.'.$e['nip'].'@siper.invalid';
                    if (User::query()->where('email',$email)->exists()) throw new RuntimeException('Alias akun bertabrakan; periksa akun melalui Administrator Sistem. Tidak ada perubahan disimpan.');
                    $counts['akun_baru']++;
                    if (!$apply) continue;
                    $password = bin2hex(random_bytes(16));
                    User::query()->create(['employee_id'=>$employee->id,'name'=>$employee->name,'email'=>$email,'password'=>$password,'role'=>'pegawai','is_active'=>$testAccounts]);
                    if ($testAccounts) $credentials[] = [$email,$password];
                }
                if ($apply && $credentials) {
                    // Outside the public disk. Never overwrite an existing credential file.
                    $dir = storage_path('app/dpupr-credentials');
                    if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('Tidak dapat membuat direktori kredensial.');
                    if (is_link($dir) || !chmod($dir,0700)) throw new RuntimeException('Direktori kredensial tidak aman.');
                    $file = $dir.'/akun-uji-'.bin2hex(random_bytes(8)).'.csv';
                    $oldMask = umask(0077);
                    try { $fp = fopen($file,'xb'); } finally { umask($oldMask); }
                    if (!$fp) throw new RuntimeException('Tidak dapat membuat daftar akun uji.');
                    try {
                        if (!chmod($file,0600) || fputcsv($fp,['login','kata_sandi_sementara'],',','"','') === false) throw new RuntimeException('Gagal menulis daftar akun.');
                        foreach ($credentials as $record) if (fputcsv($fp,$record,',','"','') === false) throw new RuntimeException('Gagal menulis daftar akun.');
                    } finally { fclose($fp); }
                }
                if ($apply) app(AuditService::class)->record('dpupr.roster.imported',null,[], $counts + ['akun_uji'=>$testAccounts,'source'=>$data['source']]);
                return ['counts'=>$counts,'credentials'=>$file,'source'=>$data['source']];
            });
        } catch (\Throwable $e) {
            if ($file && is_file($file)) unlink($file);
            throw $e;
        }
    }
}
