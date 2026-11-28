<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Script\Script;
use Mezinn\ElasticsearchQueryBuilder\Script\ScriptParameters;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScriptSort;
use Mezinn\ElasticsearchQueryBuilder\Sort\ScriptSortType;
use Mezinn\ElasticsearchQueryBuilder\Sort\SortOrder;

it('serializes the type, the script and the order', function (): void {
    $sort = new ScriptSort(
        Script::source("doc['price'].value * params.rate", parameters: new ScriptParameters(['rate' => 1.19])),
        ScriptSortType::Number,
    );

    expect($sort)->toSerializeTo(<<<'JSON'
        {"_script": {"type": "number", "script": {"source": "doc['price'].value * params.rate", "params": {"rate": 1.19}}, "order": "asc"}}
        JSON);
});

it('copies itself with any part changed', function (): void {
    $sort = new ScriptSort(Script::source('1'), ScriptSortType::Number);

    expect($sort->withScript(Script::stored('label'))->withType(ScriptSortType::String)->withOrder(SortOrder::Descending))
        ->toSerializeTo('{"_script": {"type": "string", "script": {"id": "label"}, "order": "desc"}}')
        ->and($sort)->toSerializeTo('{"_script": {"type": "number", "script": {"source": "1"}, "order": "asc"}}');
});
