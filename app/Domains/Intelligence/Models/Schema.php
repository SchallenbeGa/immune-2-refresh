<?php

namespace App\Domains\Intelligence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $data
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|Schema newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Schema newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Schema query()
 * @method static \Illuminate\Database\Eloquent\Builder|Schema whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Schema whereData($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Schema whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Schema whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Schema whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Schema extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'data',
    ];
}
