<?php

namespace App\Http\Middleware;

use App\Enums\BatchStatus;
use App\Models\MedicineBatch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'role_short_label' => $user->role->shortLabel(),
                    'is_pharmacist' => $user->isPharmacist(),
                    'is_active' => $user->is_active,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                    'updated_at' => $user->updated_at?->toISOString(),
                ] : null,
            ],
            'demoMode' => (bool) config('pharmawatch.demo_mode'),
            'sidebarCounts' => fn () => $user ? $this->computeSidebarCounts() : [
                'expiredCount' => 0,
                'criticalCount' => 0,
                'returnDeadlineCount' => 0,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{expiredCount: int, criticalCount: int, returnDeadlineCount: int}
     */
    private function computeSidebarCounts(): array
    {
        $today = Carbon::today();
        $criticalCutoff = $today->copy()->addDays((int) config('pharmawatch.expiry_critical_days', 180));
        $urgentReturnDays = (int) config('pharmawatch.return_urgent_days', 30);

        $batches = MedicineBatch::query()
            ->select(['id', 'supplier_id', 'expired_at', 'current_qty', 'status'])
            ->with(['supplier:id,return_window_days'])
            ->whereIn('status', [BatchStatus::Active, BatchStatus::Quarantined])
            ->where('current_qty', '>', 0)
            ->whereDate('expired_at', '<=', $criticalCutoff)
            ->get();

        $expiredCount = 0;
        $criticalCount = 0;
        $returnDeadlineCount = 0;

        foreach ($batches as $batch) {
            $daysLeft = (int) $today->diffInDays($batch->expired_at, false);

            if ($daysLeft <= 0) {
                $expiredCount++;

                continue;
            }

            $criticalCount++;

            if ($batch->status === BatchStatus::Active && $batch->supplier) {
                $daysToReturn = $daysLeft - $batch->supplier->return_window_days;
                if ($daysToReturn >= 0 && $daysToReturn <= $urgentReturnDays) {
                    $returnDeadlineCount++;
                }
            }
        }

        return [
            'expiredCount' => $expiredCount,
            'criticalCount' => $criticalCount,
            'returnDeadlineCount' => $returnDeadlineCount,
        ];
    }
}
