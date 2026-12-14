<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(FilterRequest $request): View
    {
        $query = AuditLog::query()->with('user')->orderByDesc('created_at')->orderByDesc('id');

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($type = $request->input('object_type')) {
            $query->where('object_type', $type);
        }
        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }
        if ($from = $request->input('from')) {
            $query->where('created_at', '>=', CarbonImmutable::parse($from, LocalTime::tz())->startOfDay()->utc());
        }
        if ($to = $request->input('to')) {
            $query->where('created_at', '<', CarbonImmutable::parse($to, LocalTime::tz())->addDay()->startOfDay()->utc());
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'users' => User::whereIn('id', AuditLog::query()->select('user_id')->whereNotNull('user_id')->distinct())->orderBy('name')->get(['id', 'name']),
            'types' => AuditLog::query()->whereNotNull('object_type')->distinct()->orderBy('object_type')->pluck('object_type'),
            'actions' => AuditLog::ACTIONS,
        ]);
    }
}
