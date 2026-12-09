<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_migration_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('run_id')->index();
            $table->string('tenant_id')->index();
            $table->string('status', 10);
            $table->string('migration')->nullable();
            $table->text('error')->nullable();
            $table->string('release')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_migration_runs');
    }
};
