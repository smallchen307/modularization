<?php

namespace Modules\Content\Actions;

use App\Core\EventBus;
use Modules\Content\Models\Post;

class UpsertPost
{
    /**
     * Create or update a post with dirty-aware event emission.
     *
     * Status transitions:
     *   draft/archived → published : emit post.published
     *   published → draft/archived : emit post.unpublished
     *   other dirty changes        : emit post.updated
     */
    public function handle(?int $id, array $data, ?int $actingUserId = null): Post
    {
        if ($id === null) {
            return $this->create($data, $actingUserId);
        }

        return $this->update($id, $data);
    }

    private function create(array $data, ?int $actingUserId): Post
    {
        // Default status is draft on creation
        $data['status'] = $data['status'] ?? Post::STATUS_DRAFT;

        if ($actingUserId !== null && ! isset($data['author_id'])) {
            $data['author_id'] = $actingUserId;
        }

        // Auto-fill published_at when going published immediately
        if ($data['status'] === Post::STATUS_PUBLISHED && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $post = Post::create($data);

        if ($post->status === Post::STATUS_PUBLISHED) {
            EventBus::emit('post.published', ['post_id' => $post->id]);
        }

        return $post;
    }

    private function update(int $id, array $data): Post
    {
        /** @var Post $post */
        $post = Post::findOrFail($id);

        $previousStatus = $post->status;

        // Auto-fill published_at when transitioning to published
        if (
            isset($data['status']) &&
            $data['status'] === Post::STATUS_PUBLISHED &&
            $previousStatus !== Post::STATUS_PUBLISHED &&
            empty($data['published_at']) &&
            $post->published_at === null
        ) {
            $data['published_at'] = now();
        }

        $post->fill($data);
        $dirty = $post->isDirty();
        $post->save();

        if (! $dirty) {
            return $post;
        }

        $newStatus = $post->status;

        if ($previousStatus !== Post::STATUS_PUBLISHED && $newStatus === Post::STATUS_PUBLISHED) {
            EventBus::emit('post.published', ['post_id' => $post->id]);
        } elseif ($previousStatus === Post::STATUS_PUBLISHED && $newStatus !== Post::STATUS_PUBLISHED) {
            EventBus::emit('post.unpublished', ['post_id' => $post->id]);
        } else {
            EventBus::emit('post.updated', ['post_id' => $post->id]);
        }

        return $post;
    }
}
