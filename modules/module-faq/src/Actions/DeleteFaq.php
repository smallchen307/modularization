<?php

namespace Modules\Faq\Actions;

use App\Core\EventBus;
use Modules\Faq\Models\Faq;

class DeleteFaq
{
    public function handle(int $id): void
    {
        /** @var Faq $faq */
        $faq = Faq::findOrFail($id);

        $faq->delete();

        EventBus::emit('faq.deleted', ['faq_id' => $id]);
    }
}
