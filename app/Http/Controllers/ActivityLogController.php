<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The audit trail / activity log report the e-billing procedure asks the front end to show and print.
 */
class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('reports.activity', [
            'logs' => AuditLog::query()
                ->where('business_id', $request->user()->business_id)
                ->with('user:id,name')
                ->orderByDesc('id')
                ->simplePaginate(100),
        ]);
    }
}
