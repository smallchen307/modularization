<?php

namespace Modules\Email\Mail;

use Illuminate\Mail\Mailable;

/**
 * Generic HTML mailable used by EmailDispatcher to send rendered template content.
 */
class HtmlMailable extends Mailable
{
    public function __construct(
        private readonly string $htmlBody,
    ) {}

    public function build(): self
    {
        return $this->html($this->htmlBody);
    }
}
