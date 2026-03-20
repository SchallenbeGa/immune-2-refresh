<?php

namespace App\Domains\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $client_id
 * @property string $client_secret
 * @property string|null $class
 * @property string|null $svg
 * @property int $enabled
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider query()
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereClass($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereClientSecret($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereEnabled($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereSvg($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SSOProvider whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class SSOProvider extends Model
{
    protected $table = 'sso_providers';

    protected $fillable = [
        'key',
        'name',
        'client_id',
        'client_secret',
        'class',
        'svg',
        'enabled',
    ];
}
