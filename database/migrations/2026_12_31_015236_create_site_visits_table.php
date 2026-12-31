<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One row for each visitor, page and day. */
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->char('visitor', 26);
            $table->string('page', 60)->index();
            $table->unsignedInteger('hits')->default(1);
            $table->unique(['date', 'visitor', 'page']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
