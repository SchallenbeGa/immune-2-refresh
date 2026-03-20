<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $key
 * @property string $type
 * @property string|null $value
 * @property array|null $meta
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Domains\Publishing\Models\SiteSettingVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting query()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereMeta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSetting whereValue($value)
 *
 * @mixin \Eloquent
 */
class SiteSetting extends Model
{
    use HasFactory;

    protected $table = 'site_settings';

    protected $fillable = ['key', 'type', 'value', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];

    public static function val($key, $default = null): mixed
    {
        $cacheKey = "site_setting:{$key}";

        return Cache::rememberForever($cacheKey, function () use ($key, $default): mixed {
            $m = self::where('key', $key)->first();

            return $m ? $m->value : $default;
        });
    }

    public static function put($key, $value, $type = 'text', $meta = null, $userId = null, $note = null): SiteSetting
    {
        $attributes = ['type' => $type, 'value' => $value, 'meta' => $meta];

        /** @var SiteSetting $item */
        $item = self::updateOrCreate(['key' => $key], $attributes);

        SiteSettingVersion::create([
            'site_setting_id' => $item->id,
            'key' => $item->key,
            'type' => $item->type,
            'value' => $item->value,
            'meta' => $item->meta,
            'user_id' => $userId,
            'note' => $note,
        ]);

        // clear cache
        Cache::forget("site_setting:{$key}");

        return $item;
    }

    public static function allKeyed(): mixed
    {
        return Cache::rememberForever('site_settings:all', function (): array {
            return self::all()->pluck('value', 'key')->toArray();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('site_settings:all');
        foreach (self::pluck('key') as $k) {
            Cache::forget("site_setting:{$k}");
        }
    }

    public function versions(): HasMany // Return type hint kept as HasMany
    {
        return $this->hasMany(SiteSettingVersion::class, 'site_setting_id');
    }
}
