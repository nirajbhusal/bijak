<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function index(BackupService $backups): View
    {
        return view('backups.index', ['backups' => $backups->all()]);
    }

    public function store(Request $request, BackupService $backups, AuditLogger $audit): RedirectResponse
    {
        $name = $backups->create();
        $audit->record('backup.created', null, ['file' => $name], $request->user()->business_id, $request->user()->id);

        return redirect()->route('backups.index')->with('status', __('Backup made. Download it and keep a copy somewhere other than this computer.'));
    }

    public function download(Request $request, string $name, BackupService $backups, AuditLogger $audit): BinaryFileResponse
    {
        $path = $backups->path($name);
        abort_if($path === null, 404);
        $audit->record('backup.downloaded', null, ['file' => $name], $request->user()->business_id, $request->user()->id);

        return response()->download($path, $name, ['Content-Type' => 'application/gzip']);
    }
}
