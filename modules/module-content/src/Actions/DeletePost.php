<?php

namespace Modules\Content\Actions;

use App\Core\EventBus;
use Modules\Content\Models\Post;

class DeletePost
{
    /**
     * Soft-delete a post and emit post.deleted.
     */
    public function handle(int $id): void
    {
        /** @var Post $post */
        $post = Post::findOrFail($id);

        $post->delete();

        EventBus::emit('post.deleted', ['post_id' => $id]);
    }
}
