<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\SwitchDemoRoleRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DemoSwitcherController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function switch(SwitchDemoRoleRequest $request): RedirectResponse
    {
        $targetRole = UserRole::from((string) $request->validated('role'));

        $preferredEmail = $targetRole === UserRole::Pharmacist
            ? 'apoteker@pharmawatch.test'
            : 'gudang@pharmawatch.test';

        $targetUser = User::query()
            ->where('email', $preferredEmail)
            ->where('is_active', true)
            ->first()
            ?? User::query()
                ->where('role', $targetRole->value)
                ->where('is_active', true)
                ->orderBy('id')
                ->firstOrFail();

        $previousUser = $request->user();

        Auth::login($targetUser);
        $request->session()->regenerate();

        $this->auditLogService->record(
            user: $targetUser,
            action: 'auth.demo_switched',
            auditableType: User::class,
            auditableId: $targetUser->id,
            description: sprintf(
                'Beralih sesi Mode Demo ke %s (%s).',
                $targetUser->name,
                $targetRole->shortLabel(),
            ),
            oldValues: $previousUser ? ['role' => $previousUser->role->value] : null,
            newValues: ['role' => $targetRole->value],
            request: $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Masuk sebagai %s (%s).', $targetUser->name, $targetRole->shortLabel()),
        ]);

        $referer = (string) $request->headers->get('referer', '');
        if ($previousUser === null || str_contains($referer, '/login') || ($targetRole === UserRole::WarehouseStaff && str_contains($referer, '/audit-logs'))) {
            return redirect()->route('dashboard');
        }

        return back();
    }
}
