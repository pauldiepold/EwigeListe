<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Gate;

class Player extends Model
{
    use HasFactory;

    protected $attributes = [
        'hide' => false,
    ];

    protected $appends = [
        'avatar_path',
    ];

    protected $fillable = ['first_name', 'last_name'];

    public function getPathAttribute()
    {
        return $this->path();
    }

    public function path()
    {
        return route('players.show', $this, false);
    }

    /**
     * Mit `$group` führt der Link zum Profil in dieser Liste.
     */
    public function pathFor(?User $viewer, ?Group $group = null): ?string
    {
        if (! Gate::forUser($viewer)->allows('view', $this)) {
            return null;
        }

        return $group === null ? $this->path() : route('players.show', [$this, $group], false);
    }

    public function getAvatarPathAttribute()
    {
        return $this->user?->avatar_path;
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function rounds()
    {
        return $this->belongsToMany(Round::class)->withTimestamps()->withPivot('index');
    }

    /**
     * Die neueste Runde des Spielers, Ziel von „Aktuelle Runde“.
     */
    public function latestRound(): BelongsToMany
    {
        return $this->rounds()->latest();
    }

    public function games()
    {
        return $this->belongsToMany(Game::class)
            ->withTimestamps()
            ->withPivot('points', 'soloist', 'won', 'misplayed')
            ->using(GamePlayer::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function createdRounds()
    {
        return $this->hasMany('App\Models\Round', 'created_by');
    }

    public function createdGames()
    {
        return $this->hasMany('App\Models\Game', 'created_by');
    }

    public function createdGroups()
    {
        return $this->hasMany(Group::class, 'created_by');
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'profiles')
            ->withTimestamps()
            ->using(Profile::class)
            ->withCount('rounds')
            ->orderByRaw('rounds_count desc');
    }

    public function badges()
    {
        return $this->hasMany(Badge::class)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->where('player_id', '!=', 0);
    }

    public function profiles()
    {
        return $this->hasMany(Profile::class);
    }

    public function gamePlayers()
    {
        return $this->hasMany(GamePlayer::class);
    }
}
