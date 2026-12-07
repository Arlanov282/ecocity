<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateTimeHelper;

class AuditController extends Controller
{
    public function index(ListFilterRequest $request)
    {
        $f = $request->filters();
        $query = AuditLog::with('user')->latest('id');

        if (isset($f['user'])) {
            $query->where('user_id', (int) $f['user']);
        }
        if (isset($f['type'])) {
            $query->where('subject_type', $f['type']);
        }
        if (isset($f['action'])) {
            $query->where('action', $f['action']);
        }
        if ($from = DateTimeHelper::dayStart($f['from'] ?? null)) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = DateTimeHelper::dayEnd($f['to'] ?? null)) {
            $query->where('created_at', '<=', $to);
        }

        return view('audit.index', [
            'logs' => $query->paginate(25)->withQueryString(),
            'filters' => $f,
            'users' => User::whereIn('id', AuditLog::select('user_id')->whereNotNull('user_id')->distinct())->orderBy('name')->get(['id', 'name']),
            'types' => AuditLog::select('subject_type')->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
