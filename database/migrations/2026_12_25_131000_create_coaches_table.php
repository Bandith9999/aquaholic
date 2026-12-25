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
        Schema::create('coaches', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('role')->default('Swimming coach');
            $table->string('photo')->nullable();
            $table->json('face')->nullable();        // {x, y, zoom}: where the face is, in %
            $table->string('cover')->nullable();
            $table->json('cover_focus')->nullable(); // {x, y}
            $table->json('bio')->nullable();
            $table->json('experience')->nullable();
            $table->json('background')->nullable();
            $table->json('qualifications')->nullable();
            $table->json('certificates')->nullable(); // [{image, title}]
            $table->json('gallery')->nullable();      // [{image, caption}]
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coaches');
    }
};
