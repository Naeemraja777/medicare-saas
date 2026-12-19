<?php

use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\SuperAdmin\TenantController;

use App\Http\Controllers\InvoiceController;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Http\Controllers\ActivityLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return match (auth()->user()->role) {
        User::ROLE_SUPER_ADMIN => redirect()->route('super-admin.tenants.index'),
        User::ROLE_ADMIN        => redirect()->route('admin.dashboard'),
        User::ROLE_DOCTOR       => redirect()->route('doctor.appointments'),
        User::ROLE_RECEPTIONIST => redirect()->route('reception.scheduler'),

    };
});

//Platform super admin only
Route::middleware(['auth', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/tenants',[TenantController::class,'index'])->name('tenants.index');
    Route::get('/tenants/{tenant}',[TenantController::class,'show'])->name('tenants.show');
    Route::patch('/tenants/{tenant}/toggle-status',[TenantController::class,'toggleStatus'])->name('tenants.toggle-status');
    Route::patch('/tenants/{tenant}/plan',[TenantController::class,'updatePlan'])->name('tenants.update-plan');
});
// 1. Appointment Booking: ONLY Clinic Admin & Receptionist
Route::middleware(['auth', 'role:clinic_admin,receptionist'])->group(function () {
    Route::resource('appointments',AppointmentController::class)->only(['store','create']);

});
// 2. Prescription  Creation only Doctor
Route::middleware(['auth', 'role:doctor'])->group(function () {
    Route::get('appointments/{appointment}/prescriptions/create',[PrescriptionController::class,'create'])->name('prescriptions.create');
    Route::post('appointments/{appointment}/prescriptions',[PrescriptionController::class,'store'])->name('prescriptions.store');

});

// 2. Shared Resources (Admin, Doctor, Receptionist)
Route::middleware(['auth', 'role:clinic_admin,doctor,receptionist'])->group(function () {
    Route::resource('appointments', AppointmentController::class)->except(['create', 'store']);
    Route::patch('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])
        ->name('appointments.update-status');

    Route::resource('patients', PatientController::class)->except('destroy');
    Route::get('prescriptions',[PrescriptionController::class,'index'])->name('prescriptions.index');
    Route::get('prescriptions/{prescription}',[PrescriptionController::class,'show'])->name('prescriptions.show');
    Route::get('prescripitons/{prescription}/pdf',[PrescriptionController::class,'downloadPdf'])->name('prescriptions.pdf');


});

// 3. Clinic Admin ONLY
Route::middleware(['auth', 'role:clinic_admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        $stats = [
            'doctors'      => Doctor::count(),
            'patients'     => Patient::count(),
            'appointments' => Appointment::count(),
            'staff'        => User::count(),
        ];

        $staffMembers = User::with('doctorProfile')->get();
        return view('dashboards.admin', compact('stats', 'staffMembers'));
    })->name('admin.dashboard');

    Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');

    Route::post('/staff', [StaffController::class, 'store'])->name('add.staff.store');
    Route::get('/audit-logs', [ActivityLogController::class, 'index'])->name('audit-logs.index');
});

// 4. Doctor ONLY (Strictly filtered to logged-in doctor's profile)
Route::middleware(['auth', 'role:doctor'])->prefix('doctor')->group(function () {
    Route::get('/appointments', function () {
        $doctorId = auth()->user()->doctorProfile?->id ?? 0;

        $appointments = Appointment::with('patient')
            ->where('doctor_id', $doctorId)
            ->latest('appointment_date')
            ->get();

        return view('dashboards.doctor', compact('appointments'));
    })->name('doctor.appointments');
});

// 5. Receptionist ONLY
Route::middleware(['auth', 'role:receptionist'])->prefix('reception')->group(function () {
    Route::get('/scheduler', function () {
        $doctors = Doctor::with('user')->where('status', 'active')->get();
        $appointments = Appointment::with(['patient', 'doctor.user'])
            ->latest('appointment_date')
            ->get();

        return view('dashboards.reception', compact('doctors', 'appointments'));
    })->name('reception.scheduler');
});
Route::middleware(['auth','role:clinic_admin,receptionist'])->group(function(){
    Route::resource('invoices', InvoiceController::class)->only(['index','create','store','show']);
    Route::patch('invoices/{invoice}/pay',[InvoiceController::class,'recordPayment'])->name('invoices.pay');
    Route::get('invoices/{invoice}/pdf',[InvoiceController::class,'downloadPdf'])->name('invoices.pdf');


});

