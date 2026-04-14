<?php

namespace Modules\Faq\Actions;

use App\Core\EventBus;
use Modules\Faq\Models\FaqCategory;

class DeleteFaqCategory
{
    public function handle(int $id): void
    {
        /** @var FaqCategory $category */
        $category = FaqCategory::findOrFail($id);

        $category->delete();

        EventBus::emit('faq_category.deleted', ['faq_category_id' => $id]);
    }
}
