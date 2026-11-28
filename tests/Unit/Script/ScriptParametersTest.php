<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Script\ScriptParameters;

it('serializes the parameters by name', function (): void {
    expect(new ScriptParameters(['rate' => 1.19, 'currency' => 'EUR', 'rounded' => true, 'origin' => null, 'tiers' => [1, 2]]))
        ->toSerializeTo('{"rate": 1.19, "currency": "EUR", "rounded": true, "origin": null, "tiers": [1, 2]}');
});

it('serializes no parameters to an empty object', function (): void {
    expect(new ScriptParameters())->toSerializeTo('{}');
});

it('copies itself with a parameter added or removed', function (): void {
    $parameters = new ScriptParameters(['rate' => 1.19]);

    expect($parameters->with('currency', 'PLN'))->toSerializeTo('{"rate": 1.19, "currency": "PLN"}')
        ->and($parameters->without('rate')->with('rate', 1.23))->toSerializeTo('{"rate": 1.23}')
        ->and($parameters)->toSerializeTo('{"rate": 1.19}');
});

it('does not replace a parameter silently', function (): void {
    (new ScriptParameters(['rate' => 1.19]))->with('rate', 1.23);
})->throws(DuplicateKeyException::class, '"rate" is already in the script parameters.');

it('rejects names that are empty or not strings', function (array $parameters): void {
    new ScriptParameters($parameters);
})->with([
    'empty' => [['' => 1]],
    'integer' => [[0 => 1]],
])->throws(InvalidNameException::class);
