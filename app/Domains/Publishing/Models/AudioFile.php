<?php

namespace App\Domains\Publishing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $file_path
 * @property int|null $chat_message_id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile query()
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile whereFilePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile whereChatMessageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|AudioFile whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class AudioFile extends Model
{
    use HasFactory;
}
