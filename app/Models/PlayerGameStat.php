<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlayerGameStat extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_id', 'player_id', 'player_name', 'team', 'status', 'mp',
        'fg', 'fga', 'fg_percent', 'three_p', 'three_pa', 'three_p_percent',
        'ft', 'fta', 'ft_percent', 'orb', 'drb', 'trb', 'ast', 'stl', 'blk',
        'tov', 'pf', 'pts', 'gm_sc', 'plus_minus'
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}

