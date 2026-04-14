<?php

namespace Modules\Faq\Actions;

use App\Core\EventBus;
use Modules\Faq\Models\Faq;

class UpsertFaq
{
    public function handle(?int $id, array $data): Faq
    {
        if ($id === null) {
            return $this->create($data);
        }

        return $this->update($id, $data);
    }

    private function create(array $data): Faq
    {
        if (array_key_exists('answer', $data)) {
            $data['answer'] = $this->sanitizeAnswer($data['answer'] ?? null);
        }

        $faq = Faq::create($data);

        EventBus::emit('faq.updated', ['faq_id' => $faq->id, 'action' => 'created']);

        return $faq;
    }

    private function update(int $id, array $data): Faq
    {
        /** @var Faq $faq */
        $faq = Faq::findOrFail($id);

        if (array_key_exists('answer', $data)) {
            $data['answer'] = $this->sanitizeAnswer($data['answer']);
        }

        $faq->fill($data);
        $dirty = $faq->isDirty();
        $faq->save();

        if ($dirty) {
            EventBus::emit('faq.updated', ['faq_id' => $faq->id, 'action' => 'updated']);
        }

        return $faq;
    }

    /**
     * Rich-text sanitization: strip tags and attributes that can execute
     * JavaScript while preserving common formatting tags.
     */
    private function sanitizeAnswer(?string $answer): ?string
    {
        if ($answer === null || $answer === '') {
            return $answer;
        }

        // Remove dangerous tag bodies entirely.
        $answer = preg_replace(
            '#<\s*(script|iframe|object|embed|style|link|meta|svg)[^>]*>.*?<\s*/\s*\\1\s*>#is',
            '',
            $answer
        );

        // Kill self-closing variants of the same tags.
        $answer = preg_replace(
            '#<\s*(script|iframe|object|embed|style|link|meta|svg)[^>]*/?>#i',
            '',
            $answer
        );

        // Strip inline event handlers (onclick, onerror, onload, ...).
        $answer = preg_replace('#\s+on[a-z]+\s*=\s*("([^"]*)"|\'([^\']*)\'|[^\s>]+)#i', '', $answer);

        // Strip javascript:, data:, vbscript: URIs on href/src.
        $answer = preg_replace('#(href|src)\s*=\s*("|\')\s*(javascript|vbscript|data):[^"\']*\\2#i', '$1=$2#$2', $answer);

        return $answer;
    }
}
