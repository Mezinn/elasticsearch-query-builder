<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Suggest\SuggestMode;
use Mezinn\ElasticsearchQueryBuilder\Suggest\SuggestSort;
use Mezinn\ElasticsearchQueryBuilder\Suggest\TermSuggester;

$everyOption = <<<'JSON'
    {"text": "runing shoos", "term": {
        "field": "title",
        "size": 3,
        "suggest_mode": "popular",
        "sort": "frequency",
        "max_edits": 1,
        "prefix_length": 2,
        "min_word_length": 4,
        "analyzer": "standard"
    }}
    JSON;

it('serializes the text and the field', function (): void {
    expect(new TermSuggester('runing', new Field('title')))->toSerializeTo('{"text": "runing", "term": {"field": "title"}}');
});

it('serializes every option', function () use ($everyOption): void {
    $suggester = new TermSuggester(
        'runing shoos',
        new Field('title'),
        size: new Size(3),
        mode: SuggestMode::Popular,
        sort: SuggestSort::Frequency,
        maxEdits: 1,
        prefixLength: 2,
        minWordLength: 4,
        analyzer: 'standard',
    );

    expect($suggester)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $suggester = new TermSuggester('bots', new Field('name'));

    $copy = $suggester
        ->withText('runing shoos')
        ->withField(new Field('title'))
        ->withSize(new Size(3))
        ->withMode(SuggestMode::Popular)
        ->withSort(SuggestSort::Frequency)
        ->withMaxEdits(1)
        ->withPrefixLength(2)
        ->withMinWordLength(4)
        ->withAnalyzer('standard');

    expect($copy)->toSerializeTo($everyOption)
        ->and($suggester)->toSerializeTo('{"text": "bots", "term": {"field": "name"}}');
});

it('rejects an empty text or analyzer', function (string $text, ?string $analyzer): void {
    new TermSuggester($text, new Field('title'), analyzer: $analyzer);
})->with([['', null], ['shoos', '']])->throws(EmptyValueException::class);

it('rejects options out of range', function (?int $maxEdits, ?int $prefixLength, ?int $minWordLength): void {
    new TermSuggester('shoos', new Field('title'), maxEdits: $maxEdits, prefixLength: $prefixLength, minWordLength: $minWordLength);
})->with([[0, null, null], [3, null, null], [null, -1, null], [null, null, 0]])->throws(ValueOutOfRangeException::class);
