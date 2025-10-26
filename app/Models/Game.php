<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_id',
        'date',
        'is_playoff',
        'start_time_et',
        'arena',
        'visitor_team',
        'visitor_pts',
        'home_team',
        'home_pts',
        'game_duration',
    ];

    public function lineScores()
    {
        return $this->hasMany(LineScore::class);
    }

    public function playerStats()
    {
        return $this->hasMany(PlayerGameStat::class);
    }
}
