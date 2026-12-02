<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $name
 */
class Tag extends Model
{
    protected $fillable = ['name'];

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class);
    }

    /**
     * Turn "VIP, lead; partner" into tag IDs, creating missing tags.
     *
     * @return Collection<int, int>
     */
    public static function idsFromString(?string $value): Collection
    {
        return collect(preg_split('/[,;|]/', (string) $value))
            ->map(fn ($name) => mb_substr(trim(preg_replace('/\s+/', ' ', $name)), 0, 50))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->map(fn ($name) => static::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
                ?? static::create(['name' => $name]))
            ->pluck('id')
            ->values();
    }
}
