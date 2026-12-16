<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        $activityLogs = ActivityLog::query()
            ->with('user')
            ->latest('id')
            ->paginate(30);

        return view('admin.activity-logs.index', compact('activityLogs'));
    }
}
