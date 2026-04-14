<?php

namespace Tests\Contract;

use App\Core\ApiResponse;
use App\Core\DomainException;
use App\Core\ErrorCodes;
use Tests\TestCase;

/**
 * Ch.4 REST Contract smoke tests (Contract Test per Ch.12).
 * Validates FR-REST-001/002.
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

    public function test_error_shape_matches_contract(): void
    {
        $response = ApiResponse::error(ErrorCodes::VALIDATION_FAILED, 'bad input', 422, ['email' => ['required']]);
        $body = $response->getData(true);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(ErrorCodes::VALIDATION_FAILED, $body['code']);
        $this->assertSame('bad input', $body['message']);
        $this->assertArrayHasKey('fields', $body);
    }

    public function test_domain_exception_carries_code(): void
    {
        $e = new DomainException(ErrorCodes::OUT_OF_STOCK, 'SKU-1 sold out', 409);

        $this->assertSame(ErrorCodes::OUT_OF_STOCK, $e->errorCode);
        $this->assertSame(409, $e->httpStatus);
    }
}
