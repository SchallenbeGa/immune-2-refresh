<?php

namespace App\Domains\Platform\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $command
 * @property string $output
 * @property int $success
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read mixed $status
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory query()
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory whereCommand($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory whereOutput($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory whereSuccess($value)
 * @method static \Illuminate\Database\Eloquent\Builder|CommandHistory whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class CommandHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'command',
        'success',
        'output',
        'created_at',
    ];

    protected $dates = [
        'created_at',
    ];

    public function getStatusAttribute(): string
    {
        return $this->success ? 'Réussie' : 'Échouée';
    }
}
