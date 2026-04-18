<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalyst_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_id')->unique();
            $table->string('nest_id')->nullable()->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('author')->nullable();
            $table->string('version')->nullable();
            $table->string('image');
            $table->text('images')->nullable();
            $table->string('default_image')->nullable();
            $table->string('install_image')->nullable();
            $table->text('startup');
            $table->text('variables')->nullable();
            $table->text('features')->nullable();
            $table->json('supported_ports')->nullable();
            $table->integer('default_memory_mb')->default(1024);
            $table->integer('default_cpu_cores')->default(1);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('catalyst_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('node_id')->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('hostname');
            $table->string('public_address')->nullable();
            $table->string('location_id')->nullable()->index();
            $table->integer('max_memory_mb')->default(0);
            $table->integer('max_cpu_cores')->default(0);
            $table->bigInteger('total_disk_mb')->default(0);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('catalyst_nests', function (Blueprint $table) {
            $table->id();
            $table->string('nest_id')->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('catalyst_service_servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('server_id');
            $table->string('catalyst_user_id')->nullable();
            $table->boolean('user_was_created')->default(false);
            $table->string('server_name')->nullable();
            $table->string('node_id')->nullable();
            $table->string('node_name')->nullable();
            $table->string('template_name')->nullable();
            $table->json('connection_info')->nullable();
            $table->json('resource_allocation')->nullable();
            $table->timestamps();
            $table->unique('service_id');
            $table->index('server_id');
            $table->index('catalyst_user_id');
        });

        Schema::create('catalyst_user_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('catalyst_user_id')->unique();
            $table->string('catalyst_email');
            $table->string('catalyst_username');
            $table->string('auth_method')->default('auto');
            $table->json('role_ids')->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('catalyst_email');
        });

        Schema::create('catalyst_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('status');
            $table->integer('items_synced')->default(0);
            $table->integer('items_created')->default(0);
            $table->integer('items_updated')->default(0);
            $table->integer('items_removed')->default(0);
            $table->text('error_message')->nullable();
            $table->float('duration_seconds')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalyst_sync_logs');
        Schema::dropIfExists('catalyst_user_accounts');
        Schema::dropIfExists('catalyst_service_servers');
        Schema::dropIfExists('catalyst_nodes');
        Schema::dropIfExists('catalyst_templates');
        Schema::dropIfExists('catalyst_nests');
    }
};
