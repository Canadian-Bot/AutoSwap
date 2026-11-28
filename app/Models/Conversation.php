<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'offer_id',
        'user_one_id',
        'user_two_id',
        'last_message_at',
        'unread_count_user_one',
        'unread_count_user_two',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'unread_count_user_one' => 'integer',
            'unread_count_user_two' => 'integer',
        ];
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function getOtherUser(int $currentUserId): ?User
    {
        return $this->user_one_id === $currentUserId ? $this->userTwo : $this->userOne;
    }

    /**
     * Get the last message for this conversation.
     * Since messages don't have a conversation_id, we query by matching car_id, user IDs, and offer_id.
     */
    public function lastMessage()
    {
        return $this->morphOne(Message::class, 'conversation')->latest('created_at');
    }

    public function getUnreadCount(int $currentUserId): int
    {
        return $this->user_one_id === $currentUserId
            ? $this->unread_count_user_one
            : $this->unread_count_user_two;
    }

    public function incrementUnread(int $currentUserId): void
    {
        if ($this->user_one_id === $currentUserId) {
            $this->increment('unread_count_user_one');
        } else {
            $this->increment('unread_count_user_two');
        }
    }

    public function resetUnread(int $currentUserId): void
    {
        if ($this->user_one_id === $currentUserId) {
            $this->update(['unread_count_user_one' => 0]);
        } else {
            $this->update(['unread_count_user_two' => 0]);
        }
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId);
        });
    }

    /** Link to this thread for the given participant (sellers need ?with= to pick the buyer in direct threads). */
    public function url(int $viewerId): string
    {
        if ($this->offer_id) {
            return route('cars.messages.show.offer', ['car' => $this->car, 'offer' => $this->offer_id]);
        }

        $params = ['car' => $this->car];
        if ($this->car?->user_id === $viewerId) {
            $params['with'] = $this->getOtherUser($viewerId)?->id;
        }

        return route('cars.messages.show', $params);
    }

    public static function getOrCreateForMessage(Message $message): self
    {
        $ids = [$message->sender_id, $message->receiver_id];
        sort($ids);

        return self::firstOrCreate(
            [
                'car_id' => $message->car_id,
                'user_one_id' => $ids[0],
                'user_two_id' => $ids[1],
                'offer_id' => $message->offer_id,
            ],
            [
                'last_message_at' => $message->created_at,
            ]
        );
    }
}