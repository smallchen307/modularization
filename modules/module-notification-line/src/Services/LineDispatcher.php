<?php

namespace Modules\Line\Services;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Line\Models\LineMessage;
use Modules\Settings\Services\SettingsStore;
use Throwable;

class LineDispatcher
{
    private const LINE_PUSH_URL = 'https://api.line.me/v2/bot/message/push';

    private const MAX_MESSAGE_LENGTH = 5000;

    private const HTTP_TIMEOUT_SECONDS = 10;

    private const HTTP_RETRY_TIMES = 2;

    private const HTTP_RETRY_DELAY_MS = 200;

    public function __construct(
        private readonly SettingsStore $settings,
    ) {}

    public function sendPush(string $lineId, string $message, ?int $userId = null): LineMessage
    {
        $token = $this->settings->get('line_channel_access_token');

        if (empty($token)) {
            throw new DomainException(
                ErrorCodes::VALIDATION_FAILED,
                'LINE channel access token not configured',
                422,
            );
        }

        $this->validateLineId($lineId);
        $message = $this->validateAndNormalizeMessage($message);

        $record = LineMessage::create([
            'recipient_user_id' => $userId,
            'recipient_line_id' => $lineId,
            'message' => $message,
            'status' => 'pending',
            'attempted_at' => now(),
        ]);

        // Phase 1: HTTP transport — outcome is solely the LINE API result.
        // Listener exceptions cannot rewrite delivery status.
        $finalStatus = 'failed';
        $httpStatus = null;
        $errorSummary = null;

        try {
            $response = Http::withToken($token)
                ->timeout(self::HTTP_TIMEOUT_SECONDS)
                ->retry(self::HTTP_RETRY_TIMES, self::HTTP_RETRY_DELAY_MS, throw: false)
                ->post(self::LINE_PUSH_URL, [
                    'to' => $lineId,
                    'messages' => [
                        ['type' => 'text', 'text' => $message],
                    ],
                ]);

            $httpStatus = $response->status();
            if ($response->successful()) {
                $finalStatus = 'sent';
            } else {
                $errorSummary = $this->summarizeUpstream($httpStatus, $response->body());
            }
        } catch (Throwable $e) {
            // Log internally; never persist or publish raw exception text
            // because it can carry tokens, headers, or PII.
            Log::warning('[line] HTTP transport error', [
                'line_id' => $lineId,
                'error' => $e->getMessage(),
            ]);
            $errorSummary = 'transport_error';
        }

        $update = [
            'status' => $finalStatus,
            'http_status' => $httpStatus,
            'error_message' => $errorSummary,
        ];
        if ($finalStatus === 'sent') {
            $update['sent_at'] = now();
        }
        $record->update($update);

        // Phase 2: emit events in a separate guarded block so a misbehaving
        // listener cannot mutate the persisted delivery status.
        try {
            // 500-char preview lets module-message-log populate body_preview
            // without re-fetching upstream state.
            $preview = mb_substr($message, 0, 500);

            if ($finalStatus === 'sent') {
                EventBus::emit('line.sent', [
                    'message_id' => $record->id,
                    'recipient_line_id' => $lineId,
                    'recipient_user_id' => $userId,
                    'message' => $preview,
                ]);
            } else {
                EventBus::emit('line.failed', [
                    'message_id' => $record->id,
                    'recipient_line_id' => $lineId,
                    'recipient_user_id' => $userId,
                    'message' => $preview,
                    'http_status' => $httpStatus,
                    'error_code' => $errorSummary,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('[line] event listener failure', ['error' => $e->getMessage()]);
        }

        return $record->fresh();
    }

    private function validateLineId(string $lineId): void
    {
        if (empty(trim($lineId))) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'LINE ID must not be empty', 422);
        }

        if (preg_match('/[\r\n]/', $lineId)) {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'LINE ID must not contain CRLF characters', 422);
        }
    }

    private function validateAndNormalizeMessage(string $message): string
    {
        $stripped = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $message) ?? $message;

        if (trim($stripped) === '') {
            throw new DomainException(ErrorCodes::VALIDATION_FAILED, 'Message must not be blank', 422);
        }

        if (mb_strlen($stripped) > self::MAX_MESSAGE_LENGTH) {
            throw new DomainException(
                ErrorCodes::VALIDATION_FAILED,
                'Message exceeds maximum length of '.self::MAX_MESSAGE_LENGTH.' characters',
                422,
            );
        }

        return $stripped;
    }

    /**
     * Map upstream HTTP status to a stable internal code instead of
     * persisting raw response bodies that can carry tokens or PII.
     */
    private function summarizeUpstream(?int $status, string $body): string
    {
        return match (true) {
            $status === 400 => 'upstream_bad_request',
            $status === 401 || $status === 403 => 'upstream_auth',
            $status === 429 => 'upstream_rate_limited',
            $status >= 500 => 'upstream_server_error',
            default => 'upstream_'.($status ?? 'unknown'),
        };
    }
}
