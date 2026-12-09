<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        Schema::table('users', function (Blueprint $table) {

                $table->foreignId('tenant_id')->nullable()->change();

        });
        // 3. Ensure users.role supports 'super_admin' (handles MySQL ENUM safely)
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'clinic_admin', 'doctor', 'receptionist') NOT NULL DEFAULT 'clinic_admin'");
        }

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('clinic_admin', 'doctor', 'receptionist') NOT NULL DEFAULT 'clinic_admin'");
        }
    }
};
