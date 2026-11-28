<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Sort\DocSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

it('sorts in index order by default', function (): void {
    expect(new DocSort())->toSerializeTo('{"_doc": {"order": "asc"}}');
});

it('copies itself with another order', function (): void {
    expect((new DocSort())->withOrder(SortOrder::Descending))->toSerializeTo('{"_doc": {"order": "desc"}}');
});
