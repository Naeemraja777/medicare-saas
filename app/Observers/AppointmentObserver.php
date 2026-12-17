<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Notifications\AppointmentNotification;
class AppointmentObserver
{
    /**
     * Handle the Appointment "created" event.
     */
    public function created(Appointment $appointment): void
    {
        if($appointment->patient?->email){
            $appointment->patient->notify(
                new AppointmentNotification($appointment,'confirmation')
            );
        }
    }

    /**
     * Handle the Appointment "updated" event.
     */
    public function updated(Appointment $appointment): void
    {
        if($appointment->wasChanged('status')&&$appointment->status=='cancelled')
            if($appointment->patient?->email){
                $appointment->patient->notify(
                    new AppointmentNotification($appointment,'cancelled')
                );
            }
    }

    /**
     * Handle the Appointment "deleted" event.
     */
    public function deleted(Appointment $appointment): void
    {
        //
    }

    /**
     * Handle the Appointment "restored" event.
     */
    public function restored(Appointment $appointment): void
    {
        //
    }

    /**
     * Handle the Appointment "force deleted" event.
     */
    public function forceDeleted(Appointment $appointment): void
    {
        //
    }
}
