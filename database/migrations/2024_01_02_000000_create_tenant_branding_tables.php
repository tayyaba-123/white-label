<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * White-label settings are stored centrally (not in tenant databases) so the
 * central team can manage them and the tenant login page can use them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_brandings', function (Blueprint $table) {
            $table->string('tenant_id')->primary();
            $table->string('app_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('primary_color', 7)->nullable();
            $table->string('accent_color', 7)->nullable();
            $table->string('support_email')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('tenant_links', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('location'); // sidebar | footer
            $table->string('label');
            $table->string('url', 2048);
            $table->string('icon')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
            $table->index(['tenant_id', 'location', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_links');
        Schema::dropIfExists('tenant_brandings');
    }
};
