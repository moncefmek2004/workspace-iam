<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_memberships', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('role_id'); // NOT NULL : indispensable pour la FK composite
            $table->timestampTz('joined_at')->useCurrent();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            // Pas de doublon : un utilisateur n'est membre qu'une fois d'un workspace
            $table->unique(['workspace_id', 'user_id'], 'memberships_workspace_user_unique');

            // FK composite : le rôle DOIT appartenir au même workspace que la membership
            $table->foreign(['workspace_id', 'role_id'], 'memberships_role_same_workspace_fk')
                ->references(['workspace_id', 'id'])
                ->on('roles')
                ->noActionOnDelete();

            $table->index('user_id', 'memberships_user_id_index');
            $table->index(['workspace_id', 'role_id'], 'memberships_workspace_role_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_memberships');
    }
};
