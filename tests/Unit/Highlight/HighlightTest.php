<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Highlight;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightEncoder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlighterType;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightField;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightOrder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightTags;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;

$everyOption = <<<'JSON'
    {
        "type": "unified",
        "pre_tags": ["<b>", "<i>"],
        "post_tags": ["</b>", "</i>"],
        "fragment_size": 100,
        "number_of_fragments": 2,
        "order": "score",
        "encoder": "html",
        "require_field_match": true,
        "highlight_query": {"match": {"title": {"query": "boots"}}},
        "fields": {"title": {"number_of_fragments": 0}, "description": {}}
    }
    JSON;

$fields = static fn(): array => [
    new HighlightField(new FieldPattern('title'), numberOfFragments: 0),
    new HighlightField(new FieldPattern('description')),
];

it('serializes the fields', function (): void {
    expect(new Highlight([new HighlightField(new FieldPattern('title')), new HighlightField(new FieldPattern('*.text'))]))
        ->toSerializeTo('{"fields": {"title": {}, "*.text": {}}}');
});

it('serializes every option', function () use ($everyOption, $fields): void {
    $highlight = new Highlight(
        $fields(),
        type: HighlighterType::Unified,
        tags: new HighlightTags(['<b>', '<i>'], ['</b>', '</i>']),
        fragmentSize: 100,
        numberOfFragments: 2,
        order: HighlightOrder::Score,
        encoder: HighlightEncoder::Html,
        requireFieldMatch: true,
        highlightQuery: new MatchQuery(new Field('title'), 'boots'),
    );

    expect($highlight)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption, $fields): void {
    $highlight = new Highlight([new HighlightField(new FieldPattern('name'))]);

    $copy = $highlight
        ->withFields($fields())
        ->withType(HighlighterType::Unified)
        ->withTags(new HighlightTags(['<b>', '<i>'], ['</b>', '</i>']))
        ->withFragmentSize(100)
        ->withNumberOfFragments(2)
        ->withOrder(HighlightOrder::Score)
        ->withEncoder(HighlightEncoder::Html)
        ->withRequireFieldMatch(true)
        ->withHighlightQuery(new MatchQuery(new Field('title'), 'boots'));

    expect($copy)->toSerializeTo($everyOption)
        ->and($highlight)->toSerializeTo('{"fields": {"name": {}}}');
});

it('needs at least one field', function (): void {
    new Highlight([]);
})->throws(EmptyCollectionException::class, 'A highlight needs at least one field.');

it('rejects a field listed twice', function (): void {
    new Highlight([new HighlightField(new FieldPattern('title')), new HighlightField(new FieldPattern('title'), numberOfFragments: 0)]);
})->throws(DuplicateKeyException::class, '"title" is already in the highlight.');

it('rejects a negative fragment size or number of fragments', function (?int $fragmentSize, ?int $numberOfFragments): void {
    new Highlight([new HighlightField(new FieldPattern('title'))], fragmentSize: $fragmentSize, numberOfFragments: $numberOfFragments);
})->with([[-1, null], [null, -1]])->throws(ValueOutOfRangeException::class);

it('needs tags in pairs', function (array $preTags, array $postTags, string $exception): void {
    expect(static fn(): HighlightTags => new HighlightTags($preTags, $postTags))->toThrow($exception);
})->with([
    [[], [], EmptyCollectionException::class],
    [['<b>', '<i>'], ['</b>'], IncompatibleOptionsException::class],
]);
