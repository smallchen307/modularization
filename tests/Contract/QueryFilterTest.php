<?php

namespace Tests\Contract;

use App\Core\QueryFilter;
use Illuminate\Http\Request;
use Tests\TestCase;

class QueryFilterTest extends TestCase
{
    public function test_parses_page_and_per_page(): void
    {
        $r = Request::create('/', 'GET', ['page' => 3, 'per_page' => 50]);
        $qf = QueryFilter::fromRequest($r);
        $this->assertSame(3, $qf->page);
        $this->assertSame(50, $qf->perPage);
    }

    public function test_clamps_per_page_to_max(): void
    {
        $r = Request::create('/', 'GET', ['per_page' => 999]);
        $qf = QueryFilter::fromRequest($r);
        $this->assertSame(QueryFilter::MAX_PER_PAGE, $qf->perPage);
    }

    public function test_parses_mixed_sort_directions(): void
    {
        $r = Request::create('/', 'GET', ['sort' => '-created_at,name']);
        $qf = QueryFilter::fromRequest($r);
        $this->assertSame([
            ['field' => 'created_at', 'dir' => 'desc'],
            ['field' => 'name', 'dir' => 'asc'],
        ], $qf->sort);
    }

    public function test_parses_filter_array_syntax(): void
    {
        $r = Request::create('/', 'GET', ['filter' => ['status' => 'active', 'role_id' => [1, 2]]]);
        $qf = QueryFilter::fromRequest($r);
        $this->assertSame('active', $qf->filters['status']);
        $this->assertSame([1, 2], $qf->filters['role_id']);
    }

    public function test_q_empty_string_becomes_null(): void
    {
        $r = Request::create('/', 'GET', ['q' => '   ']);
        $qf = QueryFilter::fromRequest($r);
        $this->assertNull($qf->q);
    }
}
