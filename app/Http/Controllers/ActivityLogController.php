<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\TableExport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The audit trail / activity log report the e-billing procedure asks the front end to show and print.
 */
class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View|Response|StreamedResponse
    {
        $logs = AuditLog::query()->where('business_id', $request->user()->business_id)->with('user:id,name')->orderByDesc('id');

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            return TableExport::download($request->query('format'), 'activity-log', 'Activity log', ['Time', 'User', 'Action', 'Record', 'Details'],
                $logs->lazy()->map(fn (AuditLog $log): array => [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'System',
                    $log->action,
                    $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '',
                    $log->details(),
                ]));
        }

        return view('reports.activity', ['logs' => $logs->simplePaginate(100)]);
    }
}
