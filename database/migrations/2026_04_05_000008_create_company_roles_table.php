<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('company_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('company_roles')->cascadeOnDelete();
            $table->string('permission');

            $table->unique(['role_id', 'permission']);
        });

        Schema::create('company_customer_roles', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('company_roles')->cascadeOnDelete();
            $table->primary(['customer_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_customer_roles');
        Schema::dropIfExists('company_role_permissions');
        Schema::dropIfExists('company_roles');
    }
};
