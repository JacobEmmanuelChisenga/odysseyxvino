<?php

namespace App\Services\Community;

use App\Events\ConversationMessageSent;
use App\Models\ChatMute;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InboxService
{
    public function listConversations(User $user): Collection
    {
        $participantRows = ConversationParticipant::query()
            ->where('user_id', $user->id)
            ->with([
                'conversation.participants.user.customerProfile',
                'conversation.messages' => fn ($q) => $q->latest('id')->limit(1),
            ])
            ->get()
            ->sortByDesc(fn (ConversationParticipant $row) => $row->conversation?->last_message_at)
            ->values();

        return $participantRows;
    }

    public function unreadConversationCount(User $user): int
    {
        return ConversationParticipant::query()
            ->where('user_id', $user->id)
            ->with([
                'conversation.messages' => fn ($q) => $q->latest('id')->limit(1),
            ])
            ->get()
            ->filter(fn (ConversationParticipant $row) => $this->participantHasUnread($row, $user))
            ->count();
    }

    public function participantHasUnread(ConversationParticipant $participant, User $user): bool
    {
        $conversation = $participant->conversation;

        if (! $conversation?->last_message_at) {
            return false;
        }

        $lastMessage = $conversation->relationLoaded('messages')
            ? $conversation->messages->first()
            : $conversation->messages()->latest('id')->first();

        if (! $lastMessage || $lastMessage->user_id === $user->id) {
            return false;
        }

        if (! $participant->last_read_at) {
            return true;
        }

        return $conversation->last_message_at->greaterThan($participant->last_read_at)
            || (
                $conversation->last_message_at->equalTo($participant->last_read_at)
                && $lastMessage
                && $lastMessage->user_id !== $user->id
            );
    }

    public function openWithUser(User $user, int $otherUserId): Conversation
    {
        if ($otherUserId === $user->id) {
            throw ValidationException::withMessages([
                'user' => ['You cannot message yourself.'],
            ]);
        }

        User::query()->whereKey($otherUserId)->where('user_type', 'customer')->firstOrFail();

        $existing = ConversationParticipant::query()
            ->where('user_id', $user->id)
            ->whereHas('conversation.participants', fn ($q) => $q->where('user_id', $otherUserId))
            ->first();

        if ($existing) {
            return $existing->conversation->load([
                'participants.user.customerProfile',
            ]);
        }

        return DB::transaction(function () use ($user, $otherUserId) {
            $conversation = Conversation::query()->create([
                'last_message_at' => now(),
            ]);

            ConversationParticipant::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
            ]);

            ConversationParticipant::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $otherUserId,
            ]);

            return $conversation->load([
                'participants.user.customerProfile',
            ]);
        });
    }

    public function listMessages(User $user, int $conversationId, int $perPage = 40): LengthAwarePaginator
    {
        $conversation = $this->findConversationForUser($user, $conversationId);

        ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);

        return ConversationMessage::query()
            ->with(['user.customerProfile'])
            ->where('conversation_id', $conversation->id)
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function sendMessage(
        User $user,
        int $conversationId,
        ?string $body = null,
        ?UploadedFile $image = null,
    ): ConversationMessage {
        $this->assertNotMuted($user);

        if (! $body && ! $image) {
            throw ValidationException::withMessages([
                'body' => ['Write a message or add a photo.'],
            ]);
        }

        $conversation = $this->findConversationForUser($user, $conversationId);

        $imagePath = null;
        if ($image) {
            $imagePath = $image->store('community/inbox', 'public');
        }

        $message = ConversationMessage::query()->create([
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'body' => $body,
            'image_path' => $imagePath,
        ])->load(['user.customerProfile']);

        $conversation->update(['last_message_at' => now()]);

        ConversationMessageSent::dispatch($message);

        return $message;
    }

    private function findConversationForUser(User $user, int $conversationId): Conversation
    {
        $participant = ConversationParticipant::query()
            ->where('conversation_id', $conversationId)
            ->where('user_id', $user->id)
            ->first();

        if (! $participant) {
            throw ValidationException::withMessages([
                'conversation' => ['Conversation not found.'],
            ]);
        }

        return $participant->conversation;
    }

    private function assertNotMuted(User $user): void
    {
        $mute = ChatMute::query()->where('user_id', $user->id)->first();

        if ($mute && $mute->isActive()) {
            throw ValidationException::withMessages([
                'inbox' => ['You are muted from community messaging.'],
            ]);
        }
    }
}
