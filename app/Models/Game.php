<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    protected $guarded = ["id"];
    public function user():BelongsTo
    {
        return $this->belongsTo(User::class, "created_by");
    }

    public function gameVersion():HasMany
    {
        return $this->hasMany(GameVersion::class, "game_id");
    }

    public function scores()
    {
        return $this->hasMany(Score::class);
    }

    protected $hidden = ["created_by", "created_at", "updated_at", "deleted_at"];
}
