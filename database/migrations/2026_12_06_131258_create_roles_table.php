<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->string('description')->nullable();
            $table->string('system_key', 30)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            // Cible des futures clés étrangères composites (memberships, invitations)
            $table->unique(['workspace_id', 'id'], 'roles_workspace_id_id_unique');
            // Un seul rôle système de chaque type par workspace (plusieurs NULL autorisés)
            $table->unique(['workspace_id', 'system_key'], 'roles_workspace_system_key_unique');
        });

        // Le schema builder ne connaît pas citext : colonne et contraintes en SQL brut.
        DB::statement('ALTER TABLE roles ADD COLUMN name citext NOT NULL');
        DB::statement('ALTER TABLE roles ADD CONSTRAINT roles_workspace_name_unique UNIQUE (workspace_id, name)');
        DB::statement('ALTER TABLE roles ADD CONSTRAINT roles_name_len CHECK (char_length(name) BETWEEN 1 AND 80)');
        DB::statement("ALTER TABLE roles ADD CONSTRAINT roles_system_key_values CHECK (system_key IN ('owner', 'admin', 'member', 'viewer'))");

        // Index unique partiel : au plus UN rôle par défaut par workspace
        DB::statement('CREATE UNIQUE INDEX roles_one_default_per_workspace ON roles (workspace_id) WHERE is_default');
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
