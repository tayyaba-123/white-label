<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central audit log of every impersonation (central -> tenant and inside a
 * tenant). Kept centrally and without foreign keys so the trail survives
 * deleted users and tenants.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impersonation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('context'); // central | tenant
            $table->string('tenant_id')->index();
            $table->string('impersonator_type'); // central_admin | tenant_user
            $table->unsignedBigInteger('impersonator_id');
            $table->string('impersonator_name');
            $table->string('impersonator_email');
            $table->string('impersonator_role')->nullable();
            $table->unsignedBigInteger('impersonated_user_id');
            $table->string('impersonated_name');
            $table->string('impersonated_email');
            $table->string('impersonated_role')->nullable();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->string('return_url', 2048)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason')->nullable();
            $table->timestamps();

            $table->index(['context', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_logs');
    }
};
