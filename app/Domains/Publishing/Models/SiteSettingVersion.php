<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $mechanic_id
 * @property string $key
 * @property string|null $type
 * @property string|null $value
 * @property array|null $meta
 * @property bool $is_draft
 * @property string|null $locale
 * @property int|null $tenant_id
 * @property string|null $section
 * @property int|null $user_id
 * @property string|null $note
 * @property string|null $hash
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Domains\Publishing\Models\SiteSetting|null $mechanic
 * @property-read \App\Domains\Identity\Models\User|null $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion query()
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereHash($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereIsDraft($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereLocale($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereMechanicId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereMeta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereSection($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicVersion whereTenantId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion query()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereHash($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereIsDraft($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereLocale($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereMechanicId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereMeta($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereSection($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereTenantId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteSettingVersion whereValue($value)
 *
 * @mixin \Eloquent
 */
class SiteSettingVersion extends Model
{
    use HasFactory;

    protected $table = 'site_setting_versions';

    protected $fillable = [
        'site_setting_id',
        'key',
        'type',
        'value',
        'meta',
        'user_id',
        'note',
        'is_draft',
        'locale',
        'tenant_id',
        'section',
        'hash',
    ];

    protected $casts = [
        'meta' => 'array',
        'is_draft' => 'boolean',
    ];

    public function siteSetting(): BelongsTo
    {
        return $this->belongsTo(SiteSetting::class, 'site_setting_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Domains\Identity\Models\User::class, 'user_id');
    }

    public function diffWithText($otherText): array
    {
        $a = preg_split("/\r\n|\n|\r/", $otherText);
        $b = preg_split("/\r\n|\n|\r/", $this->value ?? '');
        $m = count($a);
        $n = count($b);
        $L = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));
        for ($i = $m - 1; $i >= 0; $i--) {
            for ($j = $n - 1; $j >= 0; $j--) {
                if ($a[$i] === $b[$j]) {
                    $L[$i][$j] = 1 + $L[$i + 1][$j + 1];
                } else {
                    $L[$i][$j] = max($L[$i + 1][$j], $L[$i][$j + 1]);
                }
            }
        }
        $i = 0;
        $j = 0;
        $diff = [];
        while ($i < $m && $j < $n) {
            if ($a[$i] === $b[$j]) {
                $diff[] = ['type' => 'context', 'line' => $a[$i]];
                $i++;
                $j++;
            } elseif ($L[$i + 1][$j] >= $L[$i][$j + 1]) {
                $diff[] = ['type' => 'del', 'line' => $a[$i]];
                $i++;
            } else {
                $diff[] = ['type' => 'add', 'line' => $b[$j]];
                $j++;
            }
        }
        while ($i < $m) {
            $diff[] = ['type' => 'del', 'line' => $a[$i]];
            $i++;
        }
        while ($j < $n) {
            $diff[] = ['type' => 'add', 'line' => $b[$j]];
            $j++;
        }

        return $diff;
    }
}
