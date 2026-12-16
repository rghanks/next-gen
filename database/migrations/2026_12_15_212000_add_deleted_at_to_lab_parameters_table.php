<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lab_parameters', 'deleted_at')) {
            Schema::table('lab_parameters', function (Blueprint $table) {
                $table->softDeletes()->after('sort_order');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lab_parameters', 'deleted_at')) {
            Schema::table('lab_parameters', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
