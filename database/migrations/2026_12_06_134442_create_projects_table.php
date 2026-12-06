<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->foreignUuid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            // Cible des futures FK composites d'éventuelles tables enfants (ex. tâches d'un projet)
            $table->unique(['workspace_id', 'id'], 'projects_workspace_id_id_unique');
            // Liste des projets d'un workspace, triés par date
            $table->index(['workspace_id', 'created_at'], 'projects_workspace_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
