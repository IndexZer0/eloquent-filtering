<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use IndexZer0\EloquentFiltering\Filter\Filterable\Filter;
use IndexZer0\EloquentFiltering\Filter\FilterType;
use IndexZer0\EloquentFiltering\Tests\TestingResources\Models\Author;

beforeEach(function (): void {
    $this->createAuthors();
});

it('works with pagination', function (): void {
    $query = Author::filter(
        [
            [
                'target' => 'name',
                'type'   => '$eq',
                'value'  => 'George Raymond Richard Martin',
            ],
        ],
        Filter::only(
            Filter::field('name', [FilterType::EQUAL]),
        ),
    );

    DB::enableQueryLog();

    /** @var LengthAwarePaginator $paginator */
    $paginator = $query->paginate();

    $queryLog = collect(DB::getQueryLog())->map(fn ($query) => [
        // Laravel < 13.10 doesn't delimit the aggregate alias. Upgrade it to the current format.
        // https://github.com/laravel/framework/pull/60140/changes
        // This preg_replace can be removed once we drop the older Laravel versions.
        'query'    => preg_replace('/ as aggregate\b/', ' as "aggregate"', $query['query']),
        'bindings' => $query['bindings'],
    ]);

    expect($queryLog->toArray())->toBe([
        [
            'query'    => 'select count(*) as "aggregate" from "authors" where "authors"."name" = ?',
            'bindings' => [
                'George Raymond Richard Martin',
            ],
        ],
        [
            'query'    => 'select * from "authors" where "authors"."name" = ? limit 15 offset 0',
            'bindings' => [
                'George Raymond Richard Martin',
            ],
        ],
    ])
        ->and($paginator)->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($paginator->count())->toBe(1)
        ->and($model = $paginator->getCollection()->first())->toBeInstanceOf(Author::class)
        ->and($model->name)->toBe('George Raymond Richard Martin');

    DB::disableQueryLog();

});
