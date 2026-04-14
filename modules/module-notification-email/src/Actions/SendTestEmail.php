<?php

namespace Modules\Email\Actions;

use Modules\Email\Models\EmailLog;
use Modules\Email\Models\EmailTemplate;
use Modules\Email\Services\EmailDispatcher;

class SendTestEmail
{
    public function __construct(
        private readonly EmailDispatcher $dispatcher,
    ) {}

    /**
     * Send a test email via template slug (if provided) or raw body.
     */
    public function handle(string $to, ?string $templateSlug, array $vars = []): EmailLog
    {
        if ($templateSlug !== null) {
            return $this->dispatcher->sendByTemplate($templateSlug, $to, $vars);
        }

        return $this->dispatcher->sendRaw($to, '[Test] Email', '<p>Test email body</p>');
    }
}
