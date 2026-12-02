<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * File index of the current snapshot of every repository.
 *
 * Used for wikilink resolution ([[Note]] → path), the search and – later –
 * backlinks. Rebuilt completely on every successful sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);              // "document" | "asset"
            $table->string('path', 512);             // relative to the snapshot root
            $table->string('name');                  // lower-cased file name, documents without extension
            $table->string('title')->nullable();
            $table->longText('body')->nullable();    // Markdown without front matter (search)
            $table->json('front_matter')->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();

            $table->unique(['repository_id', 'path']);
            $table->index(['repository_id', 'kind', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
