<?php

namespace App\Core;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * FR-REST-001: parses the standard list query contract
 *   GET /api/:resource?page=1&per_page=20&sort=-created_at,name&q=abc&filter[status]=active
 *
 * Usage:
 *   $qf = QueryFilter::fromRequest($request);
 *   $paginator = $qf->apply($query, [
 *       'searchable' => ['name', 'email'],
 *       'sortable'   => ['id', 'created_at', 'name'],
 *       'filterable' => ['status', 'role_id'],
 *   ])->paginate($qf->perPage);
 */
final class QueryFilter
{
    public const MAX_PER_PAGE = 100;

    /** @param array<int, array{field:string,dir:string}> $sort */
    public function __construct(
        public int $page,
        public int $perPage,
        public array $sort,
        public ?string $q,
        public array $filters,
    ) {}

    public static function fromRequest(Request $request, int $defaultPerPage = 20): self
    {
        $page = max(1, (int) $request->input('page', 1));
        $requested = $request->input('per_page');
        $perPage = $requested === null || $requested === ''
            ? $defaultPerPage
            : (int) $requested;
        $perPage = min(self::MAX_PER_PAGE, max(1, $perPage));

        $sort = [];
        foreach (array_filter(explode(',', (string) $request->input('sort', ''))) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            $dir = 'asc';
            if (str_starts_with($token, '-')) {
                $dir = 'desc';
                $token = substr($token, 1);
            } elseif (str_starts_with($token, '+')) {
                $token = substr($token, 1);
            }
            if ($token !== '') {
                $sort[] = ['field' => $token, 'dir' => $dir];
            }
        }

        $q = $request->input('q');
        if (is_string($q) && trim($q) === '') {
            $q = null;
        }

        $filters = $request->input('filter');
        if (! is_array($filters)) {
            $filters = [];
        }

        return new self($page, $perPage, $sort, is_string($q) ? $q : null, $filters);
    }

    /**
     * Apply searchable/sortable/filterable whitelist to an Eloquent builder.
     *
     * @param  array{searchable?:array<int,string>,sortable?:array<int,string>,filterable?:array<int,string>,defaultSort?:array<int,array{field:string,dir:string}>}  $config
     */
    public function apply(Builder $query, array $config = []): Builder
    {
        $searchable = $config['searchable'] ?? [];
        $sortable = $config['sortable'] ?? [];
        $filterable = $config['filterable'] ?? [];
        $defaultSort = $config['defaultSort'] ?? [['field' => 'id', 'dir' => 'desc']];

        if ($this->q !== null && ! empty($searchable)) {
            $q = $this->q;
            $query->where(function ($inner) use ($q, $searchable) {
                foreach ($searchable as $field) {
                    $inner->orWhere($field, 'like', "%{$q}%");
                }
            });
        }

        foreach ($this->filters as $field => $value) {
            if (! in_array($field, $filterable, true)) {
                continue;
            }
            if (is_array($value)) {
                $query->whereIn($field, $value);
            } elseif ($value === 'null') {
                $query->whereNull($field);
            } else {
                $query->where($field, $value);
            }
        }

        $applied = array_values(array_filter(
            $this->sort,
            fn ($s) => in_array($s['field'], $sortable, true),
        ));

        if (empty($applied)) {
            $applied = $defaultSort;
        }

        foreach ($applied as $s) {
            $query->orderBy($s['field'], $s['dir']);
        }

        return $query;
    }
}
