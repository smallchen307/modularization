<?php

namespace Modules\Content\Actions;

use App\Core\EventBus;
use Modules\Content\Models\Post;

/**
 * Post lifecycle events fire on *effective* visibility transitions, not
 * just on status field changes. Effective visibility is:
 *   status === 'published' AND published_at <= now()
 *
 * This guarantees scheduled (future) posts do not announce themselves as
 * public prematurely, and updates that change published_at across "now"
 * produce the correct post.published / post.unpublished signal even when
 * status itself is unchanged.
 */
class UpsertPost
{
    public function handle(?int $id, array $data, ?int $actingUserId = null): Post
    {
        if ($id === null) {
            return $this->create($data, $actingUserId);
        }

        return $this->update($id, $data);
    }

    private function create(array $data, ?int $actingUserId): Post
    {
        $data['body'] = $this->sanitizeBody($data['body'] ?? null);
        $data['status'] = $data['status'] ?? Post::STATUS_DRAFT;

        if ($actingUserId !== null && ! isset($data['author_id'])) {
            $data['author_id'] = $actingUserId;
        }

        if ($data['status'] === Post::STATUS_PUBLISHED && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        $post = Post::create($data);

        if ($this->isVisible($post)) {
            EventBus::emit('post.published', ['post_id' => $post->id]);
        }

        return $post;
    }

    private function update(int $id, array $data): Post
    {
        /** @var Post $post */
        $post = Post::findOrFail($id);

        if (array_key_exists('body', $data)) {
            $data['body'] = $this->sanitizeBody($data['body']);
        }

        $wasVisible = $this->isVisible($post);

        if (
            isset($data['status']) &&
            $data['status'] === Post::STATUS_PUBLISHED &&
            $post->status !== Post::STATUS_PUBLISHED &&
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

        $isVisible = $this->isVisible($post->fresh());

        if (! $wasVisible && $isVisible) {
            EventBus::emit('post.published', ['post_id' => $post->id]);
        } elseif ($wasVisible && ! $isVisible) {
            EventBus::emit('post.unpublished', ['post_id' => $post->id]);
        } else {
            EventBus::emit('post.updated', ['post_id' => $post->id]);
        }

        return $post;
    }

    private function isVisible(Post $post): bool
    {
        if ($post->status !== Post::STATUS_PUBLISHED) {
            return false;
        }

        $publishedAt = $post->published_at;
        if ($publishedAt === null) {
            return false;
        }

        return $publishedAt <= now();
    }

    /**
     * Rich-text sanitization: strip tags and attributes that can execute
     * JavaScript while preserving the common formatting subset a Tiptap /
     * Quill / Lexical editor emits.
     */
    private function sanitizeBody(?string $body): ?string
    {
        if ($body === null || $body === '') {
            return $body;
        }

        // Remove dangerous tag bodies entirely.
        $body = preg_replace(
            '#<\s*(script|iframe|object|embed|style|link|meta|svg)[^>]*>.*?<\s*/\s*\\1\s*>#is',
            '',
            $body
        );

        // Kill self-closing variants of the same tags.
        $body = preg_replace(
            '#<\s*(script|iframe|object|embed|style|link|meta|svg)[^>]*/?>#i',
            '',
            $body
        );

        // Strip inline event handlers (onclick, onerror, onload, ...).
        $body = preg_replace('#\s+on[a-z]+\s*=\s*("([^"]*)"|\'([^\']*)\'|[^\s>]+)#i', '', $body);

        // Strip javascript:, data:, vbscript: URIs on href/src.
        $body = preg_replace('#(href|src)\s*=\s*("|\')\s*(javascript|vbscript|data):[^"\']*\\2#i', '$1=$2#$2', $body);

        return $body;
    }
}
