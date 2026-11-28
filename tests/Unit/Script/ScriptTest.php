<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Script\Script;
use Mezinn\ElasticsearchQueryBuilder\Script\ScriptLanguage;
use Mezinn\ElasticsearchQueryBuilder\Script\ScriptParameters;

it('serializes an inline script', function (): void {
    expect(Script::source("doc['price'].value * params.rate"))
        ->toSerializeTo(<<<'JSON'
            {"source": "doc['price'].value * params.rate"}
            JSON);
});

it('serializes the language and the parameters', function (): void {
    $script = Script::source(
        "doc['price'].value * params.rate",
        ScriptLanguage::Painless,
        new ScriptParameters(['rate' => 1.19, 'currencies' => ['EUR', 'PLN']]),
    );

    expect($script)->toSerializeTo(<<<'JSON'
        {"source": "doc['price'].value * params.rate", "lang": "painless", "params": {"rate": 1.19, "currencies": ["EUR", "PLN"]}}
        JSON);
});

it('serializes a stored script', function (): void {
    expect(Script::stored('gross-price', new ScriptParameters(['rate' => 1.19])))
        ->toSerializeTo('{"id": "gross-price", "params": {"rate": 1.19}}');
});

it('copies itself with another language or parameters', function (): void {
    $script = Script::source('_score * 2');

    expect($script->withLanguage(ScriptLanguage::Expression)->withParameters(new ScriptParameters(['factor' => 2])))
        ->toSerializeTo('{"source": "_score * 2", "lang": "expression", "params": {"factor": 2}}')
        ->and($script)->toSerializeTo('{"source": "_score * 2"}');
});

it('rejects an empty source or id', function (Closure $create): void {
    $create();
})->with([
    'source' => [static fn(): Script => Script::source('')],
    'id' => [static fn(): Script => Script::stored('')],
])->throws(EmptyValueException::class);

it('does not set the language of a stored script', function (): void {
    Script::stored('gross-price')->withLanguage(ScriptLanguage::Painless);
})->throws(IncompatibleOptionsException::class, 'A stored script has its language stored with it.');
