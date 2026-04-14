<?php

namespace App\Core;

/**
 * Domain error codes per spec Ch.33.1.
 * Every module MUST use these constants when throwing business errors.
 */
final class ErrorCodes
{
    // Stock
    public const OUT_OF_STOCK = 'OUT_OF_STOCK';
    public const INSUFFICIENT_STOCK = 'INSUFFICIENT_STOCK';
    public const STOCK_RESERVED_EXPIRED = 'STOCK_RESERVED_EXPIRED';

    // Booking
    public const TIME_SLOT_UNAVAILABLE = 'TIME_SLOT_UNAVAILABLE';
    public const BOOKING_CONFLICT = 'BOOKING_CONFLICT';
    public const BOOKING_WINDOW_CLOSED = 'BOOKING_WINDOW_CLOSED';

    // Payment
    public const PAYMENT_DECLINED = 'PAYMENT_DECLINED';
    public const PAYMENT_PENDING = 'PAYMENT_PENDING';
    public const REFUND_IN_PROGRESS = 'REFUND_IN_PROGRESS';
    public const WEBHOOK_SIGNATURE_INVALID = 'WEBHOOK_SIGNATURE_INVALID';

    // Invoice
    public const INVOICE_ISSUE_FAILED = 'INVOICE_ISSUE_FAILED';
    public const UNIFORM_NUMBER_INVALID = 'UNIFORM_NUMBER_INVALID';
    public const INVOICE_ALREADY_ISSUED = 'INVOICE_ALREADY_ISSUED';

    // File
    public const FILE_TOO_LARGE = 'FILE_TOO_LARGE';
    public const FILE_TYPE_NOT_ALLOWED = 'FILE_TYPE_NOT_ALLOWED';
    public const VIRUS_DETECTED = 'VIRUS_DETECTED';
    public const FILE_UPLOAD_ERROR = 'FILE_UPLOAD_ERROR';

    // Auth
    public const TOKEN_EXPIRED = 'TOKEN_EXPIRED';
    public const RATE_LIMITED = 'RATE_LIMITED';
    public const ACCOUNT_LOCKED = 'ACCOUNT_LOCKED';
    public const INVALID_CREDENTIALS = 'INVALID_CREDENTIALS';
    public const RESET_TOKEN_INVALID = 'RESET_TOKEN_INVALID';

    // Data
    public const VALIDATION_FAILED = 'VALIDATION_FAILED';
    public const RESOURCE_NOT_FOUND = 'RESOURCE_NOT_FOUND';
    public const CONFLICT = 'CONFLICT';
    public const IDEMPOTENCY_KEY_REUSED = 'IDEMPOTENCY_KEY_REUSED';

    // Generic HTTP / authorization
    public const UNAUTHORIZED = 'UNAUTHORIZED';
    public const FORBIDDEN = 'FORBIDDEN';
    public const HTTP_ERROR = 'HTTP_ERROR';
}
