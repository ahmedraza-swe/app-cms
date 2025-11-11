<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1️⃣ Create modules table
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('vendor')->nullable(); // nullable by default
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('icon_url')->nullable();
            $table->string('homepage_url')->nullable();

            $table->enum('type', ['core', 'regular'])->default('regular');
            $table->enum('visibility', ['private', 'market'])->default('private');

            $table->boolean('is_enabled')->default(true);

            $table->timestamps();
        });

        // 2️⃣ Create module_versions table
        Schema::create('module_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')
                ->constrained('modules')
                ->cascadeOnDelete();

            $table->string('version'); // semver like 1.2.0

            $table->string('laravel_min')->nullable();
            $table->string('laravel_max')->nullable();
            $table->string('app_min')->nullable();
            $table->string('app_max')->nullable();

            $table->json('requires')->nullable();
            $table->text('changelog')->nullable();
            $table->string('sha256', 64)->nullable();

            $table->enum('status', ['draft', 'published', 'yanked'])->default('published');

            $table->timestamps();

            $table->unique(['module_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('module_versions');
        Schema::dropIfExists('modules');
    }
};
