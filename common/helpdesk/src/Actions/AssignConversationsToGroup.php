<?php

namespace Helpdesk\Actions;

use Helpdesk\Events\ConversationsAssignedToGroup;
use Helpdesk\Events\ConversationUpdated;
use Helpdesk\Models\Conversation;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class AssignConversationsToGroup
{
    public function execute(
        mixed $conversationIds,
        int $groupId,
        string $modelType = 'conversation',
    ): Collection {
        $model = app(Relation::getMorphedModel($modelType));

        $original =
            isset($conversationIds[0]) &&
            $conversationIds[0] instanceof Conversation
                ? $conversationIds
                : $model->whereIn('id', $conversationIds)->get();
        $updated = $original;

        $conversationsNotAssignedToGroup = $original->filter(
            fn($conversation) => $conversation->group_id !== $groupId,
        );

        if ($conversationsNotAssignedToGroup->isNotEmpty()) {
            $ids = $conversationsNotAssignedToGroup->pluck('id');
            $model->whereIn('id', $ids)->update(['group_id' => $groupId]);
            $updated = $model->whereIn('id', $ids)->get();

            // fire updated event for each updated conversation so triggers are run for each one
            foreach ($original as $k => $originalConversation) {
                event(
                    new ConversationUpdated(
                        $updated[$k],
                        $originalConversation,
                    ),
                );
            }

            event(new ConversationsAssignedToGroup($updated));
        }

        return $updated;
    }
}
