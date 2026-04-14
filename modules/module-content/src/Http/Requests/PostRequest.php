<?php

namespace Modules\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Content\Models\Post;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Auth and permission checks are applied at the route level.
        return true;
    }

    public function rules(): array
    {
        $postId = $this->route('id');

        return [
            'title'               => ['required', 'string', 'max:255'],
            // Lowercase SEO-safe slugs only so URLs stay canonical.
            'slug'                => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9\-_]*$/', 'unique:posts,slug'.($postId ? ','.$postId : '')],
            'excerpt'             => ['nullable', 'string'],
            'body'                => ['required', 'string'],
            'cover_image_file_id' => ['nullable', 'integer'],
            'category_id'         => ['nullable', 'integer', 'exists:categories,id'],
            'status'              => ['nullable', 'string', 'in:'.implode(',', [Post::STATUS_DRAFT, Post::STATUS_PUBLISHED, Post::STATUS_ARCHIVED])],
            'published_at'        => ['nullable', 'date'],
            'author_id'           => ['nullable', 'integer'],
            'is_featured'         => ['nullable', 'boolean'],
            'sort'                => ['nullable', 'integer'],
            'locale'              => ['nullable', 'string', 'max:20'],
        ];
    }
}
