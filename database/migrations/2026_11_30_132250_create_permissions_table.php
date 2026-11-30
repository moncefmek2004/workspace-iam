<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique('permissions_code_unique');
            $table->string('description')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        // Format imposé : minuscules et underscores, un point au milieu (ex. projects.read)
        DB::statement(
            "ALTER TABLE permissions ADD CONSTRAINT permissions_code_format CHECK (code ~ '^[a-z_]+\.[a-z_]+$')"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
