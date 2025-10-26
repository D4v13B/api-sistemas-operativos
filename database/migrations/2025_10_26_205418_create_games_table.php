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
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('game_id')->unique();
            $table->dateTime('date');
            $table->boolean('is_playoff')->default(false);
            $table->string('start_time_et')->nullable();
            $table->string('arena')->nullable();
            $table->string('visitor_team', 10);
            $table->integer('visitor_pts')->nullable();
            $table->string('home_team', 10);
            $table->integer('home_pts')->nullable();
            $table->string('game_duration')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
