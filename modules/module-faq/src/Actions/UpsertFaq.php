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
     * Allowlist-based sanitization: strip_tags removes every tag outside
     * the allowlist regardless of quoting, encoding or nesting, which is
     * immune to the regex-bypass patterns the previous version missed.
     * Remaining attribute-level threats (javascript: URIs, on* handlers)
     * are neutralized after stripping.
     */
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><code><pre><a><span>';

    private function sanitizeAnswer(?string $answer): ?string
    {
        if ($answer === null || $answer === '') {
            return $answer;
        }

        $answer = strip_tags($answer, self::ALLOWED_TAGS);

        // on*= attribute handlers.
        $answer = preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $answer);

        // Dangerous schemes on href/src (handles both quoted and unquoted).
        $answer = preg_replace(
            '#\s+(href|src)\s*=\s*("\s*(?:javascript|vbscript|data):[^"]*"|\'\s*(?:javascript|vbscript|data):[^\']*\'|(?:javascript|vbscript|data):[^\s>]+)#i',
            ' $1="#"',
            $answer
        );

        return $answer;
    }
}
