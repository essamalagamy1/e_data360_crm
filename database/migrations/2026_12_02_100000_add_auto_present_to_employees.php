<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Automatic attendance": an owner or manager who never clocks in. Every work day
 * without a clock-in counts as present instead of absent. Off by default.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('employees', 'edata_auto_present')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->boolean('edata_auto_present')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'edata_auto_present')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('edata_auto_present');
            });
        }
    }
};
