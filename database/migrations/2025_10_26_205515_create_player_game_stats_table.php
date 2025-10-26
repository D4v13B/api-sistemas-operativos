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
        Schema::create('player_game_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->onDelete('cascade');
            $table->string('player_id')->index();
            $table->string('player_name');
            $table->string('team', 10);
            $table->string('status')->default('Played');
            $table->string('mp')->nullable(); // minutos jugados
            $table->integer('fg')->default(0);
            $table->integer('fga')->default(0);
            $table->decimal('fg_percent', 5, 3)->default(0);
            $table->integer('three_p')->default(0);
            $table->integer('three_pa')->default(0);
            $table->decimal('three_p_percent', 5, 3)->default(0);
            $table->integer('ft')->default(0);
            $table->integer('fta')->default(0);
            $table->decimal('ft_percent', 5, 3)->default(0);
            $table->integer('orb')->default(0);
            $table->integer('drb')->default(0);
            $table->integer('trb')->default(0);
            $table->integer('ast')->default(0);
            $table->integer('stl')->default(0);
            $table->integer('blk')->default(0);
            $table->integer('tov')->default(0);
            $table->integer('pf')->default(0);
            $table->integer('pts')->default(0);
            $table->decimal('gm_sc', 5, 2)->default(0);
            $table->integer('plus_minus')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_game_stats');
    }
};
