<?php

namespace App\Console\Commands;

use App\Models\Pet;
use App\Models\Vaccination;
use App\Notifications\VaccinationReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

// Run every morning by the scheduler. Reminds pet owners about vaccines they
// declined (on the reminder date) and about vaccines that are due soon or overdue.
class SendVaccinationReminders extends Command
{
    protected $signature = 'vaccines:remind {--dry-run : only count, send nothing}';

    protected $description = 'Remind pet owners about declined, due and overdue vaccinations';

    public function handle(): int
    {
        $sent = 0;

        Pet::with(['owner', 'vaccinations'])
            ->whereNotNull('owner_id')
            ->chunkById(100, function ($pets) use (&$sent) {
                foreach ($pets as $pet) {
                    // Walk-in owners have no account to notify.
                    if (!$pet->owner || !$pet->owner->is_active || str_ends_with(mb_strtolower($pet->owner->email), '@demo.furrhouse.test')) {
                        continue;
                    }

                    // The newest record of each vaccine decides where it stands.
                    $latest = $pet->vaccinations
                        ->sort(fn ($a, $b) => [$b->date_given->timestamp, $b->id] <=> [$a->date_given->timestamp, $a->id])
                        ->groupBy(fn ($v) => mb_strtolower($v->vaccine_name))
                        ->map->first();

                    foreach ($latest as $vaccination) {
                        $reason = $this->reasonFor($vaccination);
                        if (!$reason) {
                            continue;
                        }

                        // At most one reminder every 14 days for the same vaccine.
                        if ($vaccination->last_reminded_at && $vaccination->last_reminded_at->gt(now()->subDays(14))) {
                            continue;
                        }

                        if (!$this->option('dry-run')) {
                            $vaccination->setRelation('pet', $pet);

                            try {
                                $pet->owner->notify(new VaccinationReminder($vaccination, $reason));
                            } catch (\Throwable $e) {
                                Log::warning('Vaccination reminder failed: ' . $e->getMessage());
                            }

                            $vaccination->forceFill(['last_reminded_at' => now()])->save();
                        }

                        $sent++;
                    }
                }
            });

        $this->info(($this->option('dry-run') ? 'Reminders that would be sent: ' : 'Vaccination reminders sent: ') . $sent);

        return self::SUCCESS;
    }

    // Why this vaccine needs a reminder today (null = no reminder).
    private function reasonFor(Vaccination $v): ?string
    {
        if ($v->status === 'declined') {
            return ($v->remind_on && $v->remind_on->lte(today())) ? 'declined' : null;
        }

        if (!$v->due_date) {
            return null;
        }

        if ($v->due_date->isPast()) {
            return 'overdue';
        }

        return $v->due_date->lte(today()->addDays(7)) ? 'due' : null;
    }
}