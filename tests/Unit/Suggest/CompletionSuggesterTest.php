<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Suggest\CompletionSuggester;

$everyOption = <<<'JSON'
    {"prefix": "run", "completion": {"field": "suggest", "size": 5, "skip_duplicates": true, "fuzzy": {"fuzziness": "AUTO"}}}
    JSON;

it('serializes the prefix and the field', function (): void {
    expect(new CompletionSuggester('run', new Field('suggest')))
        ->toSerializeTo('{"prefix": "run", "completion": {"field": "suggest"}}');
});

it('serializes every option', function () use ($everyOption): void {
    expect(new CompletionSuggester('run', new Field('suggest'), new Size(5), true, Fuzziness::auto()))
        ->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $suggester = new CompletionSuggester('wal', new Field('name_suggest'));

    $copy = $suggester
        ->withPrefix('run')
        ->withField(new Field('suggest'))
        ->withSize(new Size(5))
        ->withSkipDuplicates(true)
        ->withFuzziness(Fuzziness::auto());

    expect($copy)->toSerializeTo($everyOption)
        ->and($suggester)->toSerializeTo('{"prefix": "wal", "completion": {"field": "name_suggest"}}');
});

it('rejects an empty prefix', function (): void {
    new CompletionSuggester('', new Field('suggest'));
})->throws(EmptyValueException::class, 'The completion prefix must not be empty.');
