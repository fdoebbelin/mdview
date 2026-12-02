<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repositories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Where the documents come from
            $table->string('source_type', 20);           // App\Enums\SourceType
            $table->string('source', 1024);               // path, URL or owner/repo
            $table->string('branch')->default('main');
            $table->string('docs_path')->default('');     // only show this sub folder

            $table->string('visibility', 20)->default('private'); // App\Enums\Visibility

            // Encrypted credentials
            $table->text('webhook_secret')->nullable();
            $table->text('access_token')->nullable();

            // Sync state
            $table->string('current_commit', 64)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->string('last_sync_status', 20)->nullable();
            $table->text('last_sync_message')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repositories');
    }
};
