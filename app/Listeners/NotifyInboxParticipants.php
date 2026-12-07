<?php

namespace App\Listeners;

use App\Events\ConversationMessageSent;
use App\Models\ConversationParticipant;
use App\Services\Notifications\ExpoPushService;

class NotifyInboxParticipants
{
    public function __construct(
        private readonly ExpoPushService $push,
    ) {}

    public function handle(ConversationMessageSent $event): void
    {
        $message = $event->message;

        $recipientIds = ConversationParticipant::query()
            ->where('conversation_id', $message->conversation_id)
            ->where('user_id', '!=', $message->user_id)
            ->pluck('user_id');

        if ($recipientIds->isEmpty()) {
            return;
        }

        $title = $message->user?->name ?? 'New message';
        $body = $message->body
            ?: ($message->image_path ? 'Sent you a photo' : 'New inbox message');

        foreach ($recipientIds as $userId) {
            $this->push->sendToUser((int) $userId, $title, $body, [
                'type' => 'inbox_message',
                'conversation_id' => $message->conversation_id,
            ]);
        }
    }
}
