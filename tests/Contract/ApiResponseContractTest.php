<?php

namespace Tests\Contract;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Tests\TestCase;

/**
 * Ch.4 REST Contract tests (Ch.12 Contract Test layer).
 */
class ApiResponseContractTest extends TestCase
{
    public function test_list_shape_matches_contract(): void
    {
        $response = ApiResponse::list([['id' => 1]], total: 5);
        $body = $response->getData(true);

        $this->assertArrayHasKey('items', $body);
        $this->assertArrayHasKey('page', $body);
        $this->assertArrayHasKey('per_page', $body);
        $this->assertArrayHasKey('total', $body);
        $this->assertSame(5, $body['total']);
    }

    public function test_error_shape_has_code_message_request_id(): void
    {
        $response = ApiResponse::error(ErrorCodes::OUT_OF_STOCK, 'sold out', 409);
        $body = $response->getData(true);

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame(ErrorCodes::OUT_OF_STOCK, $body['code']);
        $this->assertSame('sold out', $body['message']);
        $this->assertArrayHasKey('request_id', $body);
    }

    public function test_validation_error_uses_errors_key(): void
    {
        $response = ApiResponse::validationError(['email' => ['required']]);
        $body = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('VALIDATION_FAILED', $body['code']);
        $this->assertArrayHasKey('errors', $body);
        $this->assertSame(['required'], $body['errors']['email']);
        $this->assertArrayHasKey('request_id', $body);
    }

    public function test_domain_exception_carries_code(): void
    {
        $e = new DomainException(ErrorCodes::OUT_OF_STOCK, 'SKU-1 sold out', 409);

        $this->assertSame(ErrorCodes::OUT_OF_STOCK, $e->errorCode);
        $this->assertSame(409, $e->httpStatus);
    }
}
