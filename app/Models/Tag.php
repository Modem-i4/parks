<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use App\Enums\TagType;
use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Tag
 * 
 * @property int $id
 * @property string $name
 * @property bool $public
 * @property bool $custom
 * @property string|TagType $type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|Marker[] $markers
 *
 * @package App\Models
 */
class Tag extends Model
{
    use LogsChanges;
	protected $table = 'tags';

	protected $casts = [
		'public' => 'bool',
		'custom' => 'bool',
		'tag_group_id' => 'int',
		'type' => TagType::class
	];

	protected $fillable = [
		'name',
		'public',
		'custom',
		'tag_group_id',
		'type'
	];

	protected static function booted(): void
	{
		static::creating(function (Tag $tag) {
			$tag->tag_group_id ??= TagGroup::orderBy('id')->value('id');
		});
	}

	public function group(): BelongsTo
	{
		return $this->belongsTo(TagGroup::class, 'tag_group_id');
	}

	public function scopeVisibleTo(Builder $query, ?User $user): Builder
	{
		return $query->whereHas('group', fn (Builder $groups) => $groups->visibleTo($user));
	}

	public function markers()
	{
		return $this->belongsToMany(Marker::class, 'markers_tags');
	}
}
