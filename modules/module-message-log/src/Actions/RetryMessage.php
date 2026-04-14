<?php

namespace Modules\MessageLog\Actions;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\Log;
use Modules\MessageLog\Models\MessageLog;

/**
 * Re-dispatches a previously failed or sent message through its original channel.
 * Increments retry_count, marks status='retried', and emits message_log.retried.
 */
class RetryMessage
{
    /**
     * @throws DomainException when the log entry is not found or channel is unsupported
     */
    public function execute(int $logId): MessageLog
    {
        $log = MessageLog::find($logId);

        if ($log === null) {
            throw new DomainException(
                ErrorCodes::RESOURCE_NOT_FOUND,
                "MessageLog [{$logId}] not found.",
                404,
            );
        }

        $originalId = match ($log->channel) {
            'email' => $this->retryEmail($log),
            'line' => $this->retryLine($log),
            default => throw new DomainException(
                ErrorCodes::VALIDATION_FAILED,
                "Retry not supported for channel [{$log->channel}].",
                422,
            ),
        };

        // Only mark retried when the dispatcher actually accepted the resend.
        // Skipping silently (no template_key, dispatcher missing) must not
        // pretend the message was sent again.
        if ($originalId === null) {
            throw new DomainException(
                ErrorCodes::CONFLICT,
                "MessageLog [{$log->id}] cannot be retried: source dispatcher unavailable or template missing.",
                409,
            );
        }

        $log->increment('retry_count');
        $log->update(['status' => 'retried']);
        $log->refresh();

        EventBus::emit('message_log.retried', [
            'log_id' => $log->id,
            'new_dispatch_id' => $originalId,
            'channel' => $log->channel,
        ]);

        return $log;
    }

    /**
     * Re-send via EmailDispatcher when module-notification-email is present.
     *
     * @return int|null the new EmailLog id, or null when the module is absent
     */
    private function retryEmail(MessageLog $log): ?int
    {
        if (! class_exists(\Modules\Email\Services\EmailDispatcher::class)) {
            Log::warning('[message-log] RetryMessage: EmailDispatcher not available, skipping send.');
            return null;
        }

        if (empty($log->template_key)) {
            Log::warning('[message-log] RetryMessage: no template_key on log, skipping email resend.', [
                'log_id' => $log->id,
            ]);
            return null;
        }

        /** @var \Modules\Email\Services\EmailDispatcher $dispatcher */
        $dispatcher = app(\Modules\Email\Services\EmailDispatcher::class);

        $emailLog = $dispatcher->sendByTemplate(
            $log->template_key,
            $log->recipient,
            [],
        );

        return $emailLog->id;
    }

    /**
     * Re-send via LineDispatcher when module-notification-line is present.
     *
     * @return int|null the new LineMessage id, or null when the module is absent
     */
    private function retryLine(MessageLog $log): ?int
    {
        if (! class_exists(\Modules\Line\Services\LineDispatcher::class)) {
            Log::warning('[message-log] RetryMessage: LineDispatcher not available, skipping send.');
            return null;
        }

        /** @var \Modules\Line\Services\LineDispatcher $dispatcher */
        $dispatcher = app(\Modules\Line\Services\LineDispatcher::class);

        $message = $log->body_preview ?? '(retry)';

        $lineMessage = $dispatcher->sendPush(
            $log->recipient,
            $message,
        );

        return $lineMessage->id;
    }
}
