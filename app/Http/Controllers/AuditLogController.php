<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Show the most recent operations with the user who performed them.
     */
    public function index(): Response
    {
        $this->authorize('users.view');

        return Inertia::render('audit/Index', [
            'logs' => AuditLog::with('user')
                ->latest()
                ->take(100)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'module' => $log->module,
                    'user' => $log->user ? [
                        'id' => $log->user->id,
                        'name' => $log->user->name,
                        'email' => $log->user->email,
                    ] : null,
                    'subject_type' => $log->subject_type,
                    'subject_id' => $log->subject_id,
                    'properties' => $log->properties,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->toISOString(),
                ])
                ->all(),
        ]);
    }
}
