<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Size;
use Mezinn\ElasticsearchQueryBuilder\Suggest\PhraseSuggester;
use Mezinn\ElasticsearchQueryBuilder\Suggest\SuggestionHighlight;

$everyOption = <<<'JSON'
    {"text": "runing shoos", "phrase": {
        "field": "title.trigram",
        "size": 1,
        "gram_size": 3,
        "max_errors": 2.0,
        "confidence": 0.0,
        "highlight": {"pre_tag": "<em>", "post_tag": "</em>"},
        "analyzer": "trigram"
    }}
    JSON;

it('serializes the text and the field', function (): void {
    expect(new PhraseSuggester('runing shoos', new Field('title')))
        ->toSerializeTo('{"text": "runing shoos", "phrase": {"field": "title"}}');
});

it('serializes every option', function () use ($everyOption): void {
    $suggester = new PhraseSuggester(
        'runing shoos',
        new Field('title.trigram'),
        size: new Size(1),
        gramSize: 3,
        maxErrors: 2,
        confidence: 0,
        highlight: new SuggestionHighlight('<em>', '</em>'),
        analyzer: 'trigram',
    );

    expect($suggester)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $suggester = new PhraseSuggester('bots', new Field('name'));

    $copy = $suggester
        ->withText('runing shoos')
        ->withField(new Field('title.trigram'))
        ->withSize(new Size(1))
        ->withGramSize(3)
        ->withMaxErrors(2)
        ->withConfidence(0)
        ->withHighlight((new SuggestionHighlight('<b>', '</b>'))->withPreTag('<em>')->withPostTag('</em>'))
        ->withAnalyzer('trigram');

    expect($copy)->toSerializeTo($everyOption)
        ->and($suggester)->toSerializeTo('{"text": "bots", "phrase": {"field": "name"}}');
});

it('rejects an empty text or analyzer', function (string $text, ?string $analyzer): void {
    new PhraseSuggester($text, new Field('title'), analyzer: $analyzer);
})->with([['', null], ['shoos', '']])->throws(EmptyValueException::class);

it('rejects options out of range', function (?int $gramSize, ?float $maxErrors, ?float $confidence): void {
    new PhraseSuggester('shoos', new Field('title'), gramSize: $gramSize, maxErrors: $maxErrors, confidence: $confidence);
})->with([[0, null, null], [null, 0.0, null], [null, null, -0.5], [null, INF, null]])->throws(ValueOutOfRangeException::class);
