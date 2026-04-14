<?php

namespace Modules\Line\Services;

use App\Core\DomainException;
use App\Core\ErrorCodes;
use App\Core\EventBus;
use Illuminate\Support\Facades\Http;
use Modules\Line\Models\LineMessage;
use Modules\Settings\Services\SettingsStore;
use Throwable;

class LineDispatcher
{
    private const LINE_PUSH_URL = 'https://api.line.me/v2/bot/message/push';
    private const MAX_MESSAGE_LENGTH = 5000;

    public function __construct(
        private readonly SettingsStore $settings,
    ) {}

    /**
     * Send a push message to a LINE user and persist a LineMessage record.
     *
     * @throws DomainException when token is missing or input is invalid
     */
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
        $this->validateMessage($message);

        $record = LineMessage::create([
            'recipient_user_id' => $userId,
            'recipient_line_id' => $lineId,
            'message'           => $message,
            'status'            => 'pending',
            'attempted_at'      => now(),
        ]);

        try {
            $response = Http::withToken($token)->post(self::LINE_PUSH_URL, [
                'to'       => $lineId,
                'messages' => [
                    ['type' => 'text', 'text' => $message],
                ],
            ]);

            if ($response->successful()) {
                $record->update([
                    'status'  => 'sent',
                    'sent_at' => now(),
                ]);

                EventBus::emit('line.sent', [
                    'message_id'        => $record->id,
                    'recipient_line_id' => $lineId,
                    'recipient_user_id' => $userId,
                ]);
            } else {
                $record->update([
                    'status'        => 'failed',
                    'error_message' => $response->body(),
                    'http_status'   => $response->status(),
                ]);

                EventBus::emit('line.failed', [
                    'message_id'        => $record->id,
                    'recipient_line_id' => $lineId,
                    'recipient_user_id' => $userId,
                    'http_status'       => $response->status(),
                ]);
            }
        } catch (Throwable $e) {
            $record->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            EventBus::emit('line.failed', [
                'message_id'        => $record->id,
                'recipient_line_id' => $lineId,
                'recipient_user_id' => $userId,
                'error'             => $e->getMessage(),
            ]);
        }

        return $record->fresh();
    }

    private function validateLineId(string $lineId): void
    {
        if (empty(trim($lineId))) {
            throw new DomainException(
                ErrorCodes::VALIDATION_FAILED,
                'LINE ID must not be empty',
                422,
            );
        }

        if (preg_match('/[\r\n]/', $lineId)) {
            throw new DomainException(
                ErrorCodes::VALIDATION_FAILED,
                'LINE ID must not contain CRLF characters',
                422,
            );
        }
    }

    private function validateMessage(string $message): void
    {
        if (mb_strlen($message) > self::MAX_MESSAGE_LENGTH) {
            throw new DomainException(
                ErrorCodes::VALIDATION_FAILED,
                'Message exceeds maximum length of '.self::MAX_MESSAGE_LENGTH.' characters',
                422,
            );
        }
    }
}
