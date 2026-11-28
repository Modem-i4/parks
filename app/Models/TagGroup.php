<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TagGroup extends Model
{
    use LogsChanges;

    protected $fillable = ['name', 'public'];

    protected $casts = ['public' => 'boolean'];

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $user?->atLeast(UserRole::VIEWER)
            ? $query
            : $query->where('public', true);
    }
}
