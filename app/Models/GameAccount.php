<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;

class GameAccount extends Authenticatable
{
    protected $table = 'account';
    public $timestamps = false;
    protected $guarded = ['*'];
    protected $hidden = ['password'];

    protected static function booted(): void
    {
        static::addGlobalScope('portal_fields', fn (Builder $query) => $query->select(['account.id', 'account.username', 'account.password', 'account.ban', 'account.active']));
    }

    protected function casts(): array { return ['id' => 'integer', 'ban' => 'boolean', 'active' => 'integer']; }
    public function getGameAccountIdAttribute(): int { return (int) $this->id; }
    public function getDisplayNameAttribute(): string { return (string) $this->username; }
    public function getRememberTokenName(): string { return ''; }

    public function passwordStamp(): string
    {
        return hash_hmac('sha256', $this->id."\0".(string) $this->getRawOriginal('password'), (string) config('app.key'));
    }
}
