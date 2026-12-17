<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\App;

class AppointmentNotification extends Notification
{
    use Queueable;
    /**
     * @param Appointment $appointment
     * @param string $type 'confirmation' | 'reminder' | 'cancelled'
     */

    /**
     * Create a new notification instance.
     */
    public function __construct(public Appointment $appointment,public string $type='confirmation')
    {

    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $appointment=$this->appointment->loadMissing(['tenant','doctor','patient']);
        $clinicName=$appointment->tenant->name??config('app.name');
        $doctorName=$appointment->doctor->user->name??$appointment->doctor->name??'Assigned Doctor';
        $patientName=$notifiable->first_name??$notifiable->name??'Patient';
        $date=$appointment->appointment_date->format('D,M j,Y');
        $time=$appointment->appointment_date->format('h:i A');
        $subject=match($this->type){
            'reminder'=>"Reminder:Upcoming Appointment Tomorrow at {$clinicName}",
            'cancelled'=>"Appointment Cancelled - {$clinicName}",
           default=>"Appointment Confirmed - {$clinicName}",

        };
        $greeting=match($this->type){
            'reminder'=>"this is friendly reminder about your appointment tomorrow",
            'cancelled'=>"Your scheduled appointment has been cancelled",
            default=>"Your appointment has been scheduled",

        };
       $mail=(new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$patientName},")
            ->line($greeting)
            ->line("**Clinic:** {$clinicName}")
            ->line("**Doctor:** Dr. {$appointment->doctor->name}")
            ->line("**Date:** {$date}")
            ->line("**Time:** {$time}");
          if(!empty($appointment->symptoms_descriptions)&& $this->type!=='cancelled'){
            $mail->line("{$appointment->syptoms_descriptions}");
              }
        return $mail->salutation("Regards,\n{$clinicName}");
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'appointment_id'=>$this->appointment->id,
            'type'=>$this->type,


        ];
    }
}
