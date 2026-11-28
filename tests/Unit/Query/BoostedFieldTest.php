<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Query\Boost;
use Mezinn\ElasticsearchQueryBuilder\Query\BoostedField;

it('uses the caret notation', function (?Boost $boost, string $notation): void {
    expect((new BoostedField(new FieldPattern('title.*'), $boost))->toJsonValue())->toBe($notation);
})->with([
    [null, 'title.*'],
    [new Boost(3.0), 'title.*^3'],
    [new Boost(0.5), 'title.*^0.5'],
]);

it('copies itself with any part changed', function (): void {
    $field = new BoostedField(new FieldPattern('title'));

    expect($field->withField(new FieldPattern('name'))->withBoost(new Boost(2.0))->toJsonValue())->toBe('name^2')
        ->and($field->toJsonValue())->toBe('title');
});
