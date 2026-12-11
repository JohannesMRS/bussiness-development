<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A chat between one customer and one store. Only those two users may read or write it. */
class Conversation extends Model
{
    use HasFactory;

    protected $fillable = ['customer_id', 'seller_id', 'product_id', 'customer_read_at', 'seller_read_at', 'last_message_at'];

    protected function casts(): array
    {
        return [
            'customer_read_at' => 'datetime',
            'seller_read_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function hasParticipant(?User $user): bool
    {
        return $user !== null && in_array($user->id, [$this->customer_id, $this->seller_id], true);
    }

    /** The column holding when $user last read this conversation. */
    public function readColumnFor(User $user): string
    {
        return $user->id === $this->seller_id ? 'seller_read_at' : 'customer_read_at';
    }

    public function otherParty(User $user): User
    {
        return $user->id === $this->seller_id ? $this->customer : $this->seller;
    }

    public function unreadCountFor(User $user): int
    {
        $readAt = $this->{$this->readColumnFor($user)};

        return $this->messages()
            ->where('sender_id', '!=', $user->id)
            ->when($readAt, fn (Builder $q) => $q->where('created_at', '>', $readAt))
            ->count();
    }

    public function markReadBy(User $user): void
    {
        $this->forceFill([$this->readColumnFor($user) => now()])->saveQuietly();
    }

    /** Messages sent to $user (as customer or as store) that they have not read yet. */
    public static function unreadMessagesQuery(User $user): Builder
    {
        return Message::query()
            ->where('messages.sender_id', '!=', $user->id)
            ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $c) => $c->where('conversations.customer_id', $user->id)
                    ->where(fn (Builder $r) => $r->whereNull('conversations.customer_read_at')->orWhereColumn('messages.created_at', '>', 'conversations.customer_read_at')))
                ->orWhere(fn (Builder $s) => $s->where('conversations.seller_id', $user->id)
                    ->where(fn (Builder $r) => $r->whereNull('conversations.seller_read_at')->orWhereColumn('messages.created_at', '>', 'conversations.seller_read_at'))));
    }
}
