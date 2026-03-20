<?php

namespace App\Domains\Identity\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $path
 * @property string $session_id
 * @property string $recordings
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording query()
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording wherePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording whereRecordings($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording whereSessionId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|SessionRecording whereUserId($value)
 *
 * @mixin \Eloquent
 */
class SessionRecording extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'path',
        'session_id',
        'recordings',
        'user_id',
    ];

    /**
     * Write code on Method
     *
     * @return response()
     */
    public function getRouteKeyName()
    {
        return 'id';
    }
}
