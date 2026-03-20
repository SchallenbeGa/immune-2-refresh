<?php

namespace App\Domains\Intelligence\Models;

use App\Domains\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $user_query
 * @property string|null $response
 * @property string|null $code
 * @property int|null $conversation_id
 * @property int $sent
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Domains\Intelligence\Models\Conversation|null $conversation
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ChatMessage> $previousMessages
 * @property-read int|null $previous_messages_count
 * @property-read \App\Domains\Identity\Models\User $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage query()
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereConversationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereResponse($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereSent($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ChatMessage whereUserQuery($value)
 *
 * @mixin \Eloquent
 */
class ChatMessage extends Model
{
    use HasFactory;

    protected $table = 'chat_messages';

    protected $fillable = ['user_query', 'conversation_id', 'user_id', 'code', 'response', 'sent', 'role'];

    public function previousMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id', 'conversation_id')
            ->whereColumn('id', '<', 'id')
            ->orderBy('id', 'desc');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
