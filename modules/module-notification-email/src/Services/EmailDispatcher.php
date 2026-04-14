<?php

namespace Modules\Email\Services;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\Mail;
use Modules\Email\Mail\HtmlMailable;
use Modules\Email\Models\EmailLog;
use Modules\Email\Models\EmailTemplate;
use Throwable;

class EmailDispatcher
{
    public function __construct(
        private readonly TemplateRenderer $renderer,
    ) {}

    /**
     * Locate a template by slug, render it, dispatch the email, and persist an EmailLog.
     *
     * @throws DomainException when the template slug does not exist
     */
    public function sendByTemplate(string $slug, string $to, array $vars): EmailLog
    {
        $template = EmailTemplate::where('slug', $slug)->where('is_active', true)->first();

        if ($template === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "Email template [{$slug}] not found or inactive.",
                404,
            );
        }

        $renderedSubject = $this->renderer->render($template->subject, $vars);
        $renderedBody    = $this->renderer->render($template->body_html, $vars);

        $log = EmailLog::create([
            'template_slug'      => $slug,
            'to'                 => $to,
            'subject'            => $renderedSubject,
            'body_html_rendered' => $renderedBody,
            'status'             => 'pending',
            'attempted_at'       => now(),
        ]);

        try {
            Mail::to($to)->send(
                (new HtmlMailable($renderedBody))->subject($renderedSubject)
            );

            $log->update(['status' => 'sent', 'sent_at' => now()]);

            EventBus::emit('email.sent', [
                'log_id'        => $log->id,
                'template_slug' => $slug,
                'to'            => $to,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            EventBus::emit('email.failed', [
                'log_id'        => $log->id,
                'template_slug' => $slug,
                'to'            => $to,
                'error'         => $e->getMessage(),
            ]);
        }

        return $log->fresh();
    }

    /**
     * Send a raw HTML email without a stored template. Used by the test endpoint.
     */
    public function sendRaw(string $to, string $subject, string $body): EmailLog
    {
        $log = EmailLog::create([
            'template_slug'      => null,
            'to'                 => $to,
            'subject'            => $subject,
            'body_html_rendered' => $body,
            'status'             => 'pending',
            'attempted_at'       => now(),
        ]);

        try {
            Mail::to($to)->send(
                (new HtmlMailable($body))->subject($subject)
            );

            $log->update(['status' => 'sent', 'sent_at' => now()]);

            EventBus::emit('email.sent', [
                'log_id' => $log->id,
                'to'     => $to,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            EventBus::emit('email.failed', [
                'log_id' => $log->id,
                'to'     => $to,
                'error'  => $e->getMessage(),
            ]);
        }

        return $log->fresh();
    }
}
