<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LineScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_id', 'team', 'q1', 'q2', 'q3', 'q4',
        'ot1', 'ot2', 'ot3', 'total'
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}

