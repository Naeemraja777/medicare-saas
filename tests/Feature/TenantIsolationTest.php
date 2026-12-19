<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\AppointmentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_clinic_cannot_view_or_edit_another_clinics_patients(): void
    {
        $clinicA = Tenant::create(['name' => 'Alpha Clinic', 'slug' => 'alpha', 'status' => 'active']);
        $clinicB = Tenant::create(['name' => 'Beta Hospital', 'slug' => 'beta', 'status' => 'active']);

        $userA = User::factory()->create(['tenant_id' => $clinicA->id]);
        $userA->forceFill(['role' => User::ROLE_ADMIN])->save();

        $patientB = Patient::create([
            'tenant_id'     => $clinicB->id,
            'name'          => 'Secret Patient',
            'email'         => 'secret@beta.test',
            'phone'         => '03001234567',
            'date_of_birth' => '1995-05-15',
            'gender'        => 'male',
        ]);

        $this->actingAs($userA);

        $this->assertNull(Patient::find($patientB->id));

        $response = $this->get(route('patients.show', $patientB->id));
        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_audit_logs_are_strictly_isolated_per_tenant(): void
    {
        $clinicA = Tenant::create(['name' => 'Alpha Clinic', 'slug' => 'alpha', 'status' => 'active']);
        $clinicB = Tenant::create(['name' => 'Beta Hospital', 'slug' => 'beta', 'status' => 'active']);

        $userA = User::factory()->create(['tenant_id' => $clinicA->id]);
        $userA->forceFill(['role' => User::ROLE_ADMIN])->save();

        $userB = User::factory()->create(['tenant_id' => $clinicB->id]);
        $userB->forceFill(['role' => User::ROLE_ADMIN])->save();

        $this->actingAs($userB);
        Patient::create([
            'tenant_id'     => $clinicB->id,
            'name'          => 'Ayesha Khan',
            'email'         => 'ayesha@beta.test',
            'phone'         => '03009876543',
            'date_of_birth' => '1998-08-20',
            'gender'        => 'female',
        ]);

        $this->assertDatabaseHas('activity_log', [
            'tenant_id' => $clinicB->id,
            'event'     => 'created',
        ]);

        $this->actingAs($userA);
        $response = $this->get(route('audit-logs.index'));

        $response->assertStatus(200);
        $response->assertDontSee('Ayesha Khan');
    }

    public function test_booking_appointment_dispatches_queued_confirmation_notification(): void
    {
        Notification::fake();

        $clinic     = Tenant::create(['name' => 'City Care', 'slug' => 'citycare', 'status' => 'active']);
        $user       = User::factory()->create(['tenant_id' => $clinic->id]);
        $doctorUser = User::factory()->create(['tenant_id' => $clinic->id]);

        $doctor = Doctor::create([
            'tenant_id'      => $clinic->id,
            'user_id'        => $doctorUser->id,
            'specialization' => 'General Physician',
            'license_number' => 'PMC-12345',
            'phone'          => '03001112222',
            'status'         => 'active',
        ]);


        $patient = Patient::create([
            'tenant_id'     => $clinic->id,
            'name'          => 'Bilal Ahmed',
            'email'         => 'bilal@example.com',
            'phone'         => '03111234567',
            'date_of_birth' => '1990-01-10',
            'gender'        => 'male',
        ]);

        $this->actingAs($user);

        $appointment = Appointment::create([
            'tenant_id'        => $clinic->id,
            'patient_id'       => $patient->id,
            'doctor_id'        => $doctor->id,
            'appointment_date' => now()->addDay(),
            'status'           => 'scheduled',
        ]);

        Notification::assertSentTo(
            $patient,
            AppointmentNotification::class,
            fn ($notification) => $notification->type === 'confirmation'
                && $notification->appointment->id === $appointment->id
        );
    }
}
