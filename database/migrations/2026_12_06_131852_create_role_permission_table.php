<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignUuid('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();

            // Clé primaire composée : une même permission ne peut pas être liée deux fois au même rôle
            $table->primary(['role_id', 'permission_id']);
            // Recherche inverse : « quels rôles ont cette permission ? »
            $table->index('permission_id', 'role_permission_permission_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission');
    }
};
