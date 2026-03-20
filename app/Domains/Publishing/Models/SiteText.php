<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $lang
 * @property string|null $value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicTranslation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicTranslation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicTranslation query()
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicTranslation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|MechanicTranslation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText query()
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText whereLang($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SiteText whereValue($value)
 *
 * @mixin \Eloquent
 */
class SiteText extends Model
{
    use HasFactory;

    protected $table = 'site_texts';

    protected $fillable = ['key', 'lang', 'value'];
}
