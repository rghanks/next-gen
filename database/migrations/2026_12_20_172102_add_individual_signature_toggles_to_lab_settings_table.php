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
        Schema::table('lab_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_settings', 'show_technician_signature')) {
                $table->boolean('show_technician_signature')->default(true)->after('technician_signature_path');
            }
            if (!Schema::hasColumn('lab_settings', 'show_pathologist_signature')) {
                $table->boolean('show_pathologist_signature')->default(true)->after('pathologist_signature_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_settings', function (Blueprint $table) {
            if (Schema::hasColumn('lab_settings', 'show_technician_signature')) {
                $table->dropColumn('show_technician_signature');
            }
            if (Schema::hasColumn('lab_settings', 'show_pathologist_signature')) {
                $table->dropColumn('show_pathologist_signature');
            }
        });
    }
};
