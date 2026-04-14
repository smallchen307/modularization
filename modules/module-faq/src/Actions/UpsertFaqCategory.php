<?php

namespace Modules\Faq\Actions;

use App\Core\EventBus;
use Modules\Faq\Models\FaqCategory;

class UpsertFaqCategory
{
    public function handle(?int $id, array $data): FaqCategory
    {
        if ($id === null) {
            $category = FaqCategory::create($data);
            EventBus::emit('faq_category.updated', ['faq_category_id' => $category->id, 'action' => 'created']);
            return $category;
        }

        /** @var FaqCategory $category */
        $category = FaqCategory::findOrFail($id);
        $category->fill($data);
        $dirty = $category->isDirty();
        $category->save();

        if ($dirty) {
            EventBus::emit('faq_category.updated', ['faq_category_id' => $category->id, 'action' => 'updated']);
        }

        return $category;
    }
}
