<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View { return view('audit.index', ['logs' => AuditLog::query()->with('user')->when(request('action'), fn ($q, $action) => $q->where('action', 'like', "%{$action}%"))->latest()->paginate(30)->withQueryString()]); }
}
