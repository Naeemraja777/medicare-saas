<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->OnDelete('cascade');
            $table->foreignId('appointment_id')->constrained()->OnDelete('cascade');
            $table->foreignId('patient_id')->constrained()->OnDelete('cascade');
            $table->foreignId('doctor_id')->constrained()->OnDelete('cascade');
            $table->string('prescription_number')->unique();
            $table->text('diagnosis')->nullable();
            $table->text('advice')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamps();
            $table->index(['tenant_id','patient_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
