<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\EmployeeImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EmployeeImportController extends Controller
{
    public function __construct(private EmployeeImportService $imports) {}

    public function index(): View
    {
        $this->imports->purgeExpired();
        return view('employees.imports.index', ['preview' => null, 'result' => null, 'importErrors' => []]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIP', 'Nama', 'Pangkat/Golongan', 'Jabatan', 'Unit Kerja', 'Status Kepegawaian']);
            fclose($out);
        }, 'template_import_pegawai.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:5120']]);
        try {
            $preview = $this->imports->preview($request->file('file'), (int) $request->user()->id);
            return view('employees.imports.index', ['preview' => $preview, 'result' => null, 'importErrors' => []]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return redirect()->route('master.employees.import.index')->withErrors(['file' => $e->getMessage()]);
        }
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $request->validate(['token' => ['required', 'uuid']]);
        try {
            $result = $this->imports->import((string) $request->input('token'), (int) $request->user()->id);
            return view('employees.imports.index', ['preview' => null, 'result' => $result, 'importErrors' => []]);
        } catch (ValidationException $e) {
            try {
                $preview = $this->imports->load((string) $request->input('token'), (int) $request->user()->id);
            } catch (RuntimeException) {
                return redirect()->route('master.employees.import.index')->withErrors(['import' => 'Sesi import sudah tidak tersedia. Silakan unggah ulang file.']);
            }
            return view('employees.imports.index', [
                'preview' => $preview,
                'result' => null,
                'importErrors' => $e->errors()['import'] ?? ['Import tidak dapat dilanjutkan.'],
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('master.employees.import.index')->withErrors(['import' => $e->getMessage()]);
        }
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->validate(['token' => ['required', 'uuid']]);
        try {
            $this->imports->cancel((string) $request->input('token'), (int) $request->user()->id);
        } catch (RuntimeException) {
            // A stale/expired token is already effectively cancelled.
        }
        return redirect()->route('master.employees.index')->with('status', 'Import pegawai dibatalkan. Tidak ada data pegawai yang diubah.');
    }
}
