<?php

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\User;
use App\Notifications\LoanDueSoonNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckLoanNotifications extends Command
{
    protected $signature = 'notifications:check-loans';

    protected $description = 'Genera notificaciones por préstamos próximos a vencer o vencidos';

    public function handle(): int
    {
        $users = User::all()->filter(function (User $user) {
            return $user->hasPermissionTo('tech.assets.view') || $user->hasPermissionTo('assets.view');
        })->values();

        if ($users->isEmpty()) {
            $this->warn('No hay usuarios con permisos para recibir notificaciones.');
            return self::SUCCESS;
        }

        $loans = Loan::query()
            ->with(['asset.type', 'collaborator', 'destinationBranch'])
            ->where(function ($query) {
                $query->dueSoon(3)
                    ->orWhere(fn($overdue) => $overdue->overdue());
            })
            ->get();

        $sent = 0;

        foreach ($loans as $loan) {
            $statusType = $loan->isOverdue() ? 'overdue' : 'due_soon';

            foreach ($users as $user) {
                if (!$this->userCanSeeLoan($user, $loan)) {
                    continue;
                }

                $dedupeKey = "loan:{$loan->id}:{$statusType}:" . now()->toDateString();

                $alreadySent = DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $user->id)
                    ->where('type', LoanDueSoonNotification::class)
                    ->whereDate('created_at', now()->toDateString())
                    ->where('data', 'like', '%' . $dedupeKey . '%')
                    ->exists();

                if ($alreadySent) {
                    continue;
                }

                $user->notify(new LoanDueSoonNotification($loan, $statusType));
                $sent++;
            }
        }

        $this->info("Notificaciones generadas: {$sent}");

        return self::SUCCESS;
    }

    private function userCanSeeLoan(User $user, Loan $loan): bool
    {
        if ($loan->category === 'OTRO') {
            return $user->hasPermissionTo('assets.view');
        }

        return $user->hasPermissionTo('tech.assets.view');
    }
}