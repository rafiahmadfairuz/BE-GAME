<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Score extends Model
{
    protected $guarded = ["id"];

    public function user():BelongsTo
    {
        return $this->belongsTo(User::class, "user_id");
    }

    public function game()
    {
        return $this->belongsTo(Game::class, "game_id");
    }
}
