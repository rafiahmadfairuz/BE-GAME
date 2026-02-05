<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameVersion extends Model
{
    protected $guarded = ["id"];

    public function scores():HasMany
    {
        return $this->hasMany(Score::class, "game_version_id");
    }
}
