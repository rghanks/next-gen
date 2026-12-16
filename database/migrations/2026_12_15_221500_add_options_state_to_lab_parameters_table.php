<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lab_parameters', 'options_state')) {
            Schema::table('lab_parameters', function (Blueprint $table) {
                $table->json('options_state')->nullable()->after('options');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lab_parameters', 'options_state')) {
            Schema::table('lab_parameters', function (Blueprint $table) {
                $table->dropColumn('options_state');
            });
        }
    }
};
