<?php

namespace App\Console\Commands;

use App\Models\CompanyExpense;
use App\Models\UserAlert;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RemindCompanyExpenses extends Command
{
    protected $signature = 'expenses:remind';
    protected $description = 'Avisa o responsável da empresa sete dias antes de cada vencimento semanal.';

    public function handle(): int
    {
        $due = CarbonImmutable::today()->addDays(7);
        CompanyExpense::where('recurrence', 'weekly')->where('payment_status', 'pending')
            ->whereNotNull('due_date')->whereDate('due_date', '<=', $due)
            ->whereDate('start_date', '<=', $due)->whereDate('end_date', '>=', $due)
            ->chunkById(100, function ($rows) use ($due) {
                foreach ($rows as $item) {
                    DB::transaction(function () use ($item, $due) {
                        $row = CompanyExpense::lockForUpdate()->find($item->id);
                        if (!$row || $row->payment_status !== 'pending' || $row->recurrence !== 'weekly'
                            || !$row->due_date || $row->last_reminder_due === $due->toDateString()
                            || $row->start_date > $due->toDateString() || $row->end_date < $due->toDateString()) {
                            return;
                        }
                        $first = CarbonImmutable::parse($row->getRawOriginal('due_date'));
                        $owner = $row->company?->user_id;
                        if (!$owner || $first->gt($due) || $first->diffInDays($due) % 7 !== 0) {
                            return;
                        }
                        $alert = UserAlert::create([
                            'alert_text'=>'A despesa semanal #'.$row->id.' vence em '.$due->format('d/m/Y').'.',
                            'alert_link'=>route('admin.company-expenses.show', $row, false),
                        ]);
                        $alert->users()->attach($owner);
                        $row->last_reminder_due = $due->toDateString();
                        $row->timestamps = false;
                        $row->saveOrFail();
                    });
                }
            });
        return self::SUCCESS;
    }
}
