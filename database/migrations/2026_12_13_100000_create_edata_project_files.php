<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files attached to a project (Power BI, Excel, documents...). The files live
 * privately under storage/edata/projects and are only served through the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('edata_project_files')) {
            Schema::create('edata_project_files', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->index();
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name');
                $table->string('extension', 16);
                $table->string('path');
                $table->unsignedBigInteger('size')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('edata_project_files');
    }
};
