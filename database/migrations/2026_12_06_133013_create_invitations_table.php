<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->foreignUuid('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->uuid('role_id'); // NOT NULL : indispensable pour la FK composite
            $table->char('token_hash', 64)->unique('invitations_token_hash_unique');
            $table->foreignUuid('invited_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('expires_at');
            $table->timestampTz('last_sent_at')->useCurrent();
            $table->timestampTz('accepted_at')->nullable();
            $table->foreignUuid('accepted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignUuid('revoked_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('expired_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            // FK composite : le rôle DOIT appartenir au même workspace que l'invitation
            $table->foreign(['workspace_id', 'role_id'], 'invitations_role_same_workspace_fk')
                ->references(['workspace_id', 'id'])
                ->on('roles')
                ->noActionOnDelete();

            $table->index(['workspace_id', 'role_id'], 'invitations_workspace_role_index');
        });

        // Le schema builder ne connaît pas citext, les CHECK ni les index partiels : SQL brut.
        DB::statement('ALTER TABLE invitations ADD COLUMN email citext NOT NULL');

        DB::statement('ALTER TABLE invitations ADD CONSTRAINT invitations_token_hash_len CHECK (char_length(token_hash) = 64)');
        DB::statement('ALTER TABLE invitations ADD CONSTRAINT invitations_expiry_after_creation CHECK (expires_at > created_at)');
        // Une invitation n'a qu'UNE issue : acceptée, révoquée OU expirée
        DB::statement('ALTER TABLE invitations ADD CONSTRAINT invitations_single_outcome CHECK (num_nonnulls(accepted_at, revoked_at, expired_at) <= 1)');

        // Au plus UNE invitation "en attente" par email et par workspace
        DB::statement('CREATE UNIQUE INDEX invitations_pending_unique ON invitations (workspace_id, email) WHERE accepted_at IS NULL AND revoked_at IS NULL AND expired_at IS NULL');
        // Retrouver les invitations en attente d'un email
        DB::statement('CREATE INDEX invitations_pending_email_index ON invitations (email) WHERE accepted_at IS NULL AND revoked_at IS NULL AND expired_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
