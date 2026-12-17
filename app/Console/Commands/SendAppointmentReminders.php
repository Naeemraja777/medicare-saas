<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';
    protected $description = 'Dispatch queued 24-hour reminders for upcoming appointments across all clinics';

    public function handle(): int
    {
        $now = Carbon::now();
        $in24Hours = Carbon::now()->addHours(24);

        $appointments = Appointment::withoutGlobalScopes()
            ->with(['patient', 'doctor', 'tenant'])
            ->where('status', 'scheduled')
            ->whereNull('reminder_sent_at')
            ->whereBetween('appointment_date', [$now, $in24Hours])
            ->get();

        $count = 0;

        foreach ($appointments as $appointment) {
            if ($appointment->patient?->email) {
                $appointment->patient->notify(
                    new AppointmentNotification($appointment, 'reminder')
                );

                $appointment->updateQuietly(['reminder_sent_at' => now()]);
                $count++;
            }
        }

        $this->info("Dispatched {$count} appointment reminder(s) to the queue.");

        return self::SUCCESS;
    }
}
