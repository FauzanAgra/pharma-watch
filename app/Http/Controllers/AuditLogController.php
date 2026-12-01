<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', AuditLog::class);

        $action = trim((string) $request->query('action', ''));
        $userId = $request->integer('user_id');
        $search = trim((string) $request->query('search', ''));

        $logs = AuditLog::query()
            ->with(['user:id,name,email,role'])
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($userId > 0, fn ($q) => $q->where('user_id', $userId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('auditable_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            }))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at?->format('d M Y, H:i:s') ?? '—',
                'user_name' => $log->user?->name ?? 'Sistem',
                'user_role' => $log->user?->role->shortLabel() ?? 'Sistem',
                'action' => $log->action,
                'auditable_type' => $log->auditable_type ? class_basename($log->auditable_type) : '—',
                'auditable_id' => $log->auditable_id,
                'description' => $log->description,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address ?? '—',
            ]);

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role_label' => $u->role->shortLabel(),
            ]);

        return Inertia::render('audit-logs/index', [
            'logs' => $logs,
            'totalLogs' => AuditLog::query()->count(),
            'actions' => $actions,
            'users' => $users,
            'filters' => [
                'action' => $action,
                'user_id' => $userId ?: '',
                'search' => $search,
            ],
        ]);
    }
}
