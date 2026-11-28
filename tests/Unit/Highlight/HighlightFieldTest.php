<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlighterType;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightField;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightOrder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightTags;
use Mezinn\ElasticsearchQueryBuilder\Query\FullText\MatchQuery;

$everyOption = <<<'JSON'
    {"description": {
        "type": "fvh",
        "pre_tags": ["<mark>"],
        "post_tags": ["</mark>"],
        "fragment_size": 150,
        "number_of_fragments": 3,
        "order": "score",
        "require_field_match": false,
        "highlight_query": {"match": {"description": {"query": "waterproof"}}},
        "matched_fields": ["description", "description.stemmed"]
    }}
    JSON;

it('serializes a field without options to an empty object', function (): void {
    expect(new HighlightField(new FieldPattern('title')))->toSerializeTo('{"title": {}}');
});

it('serializes every option', function () use ($everyOption): void {
    $field = new HighlightField(
        new FieldPattern('description'),
        type: HighlighterType::FastVector,
        tags: HighlightTags::pair('<mark>', '</mark>'),
        fragmentSize: 150,
        numberOfFragments: 3,
        order: HighlightOrder::Score,
        requireFieldMatch: false,
        highlightQuery: new MatchQuery(new Field('description'), 'waterproof'),
        matchedFields: [new Field('description'), new Field('description.stemmed')],
    );

    expect($field)->toSerializeTo($everyOption);
});

it('copies itself with any option changed', function () use ($everyOption): void {
    $field = new HighlightField(new FieldPattern('title'));

    $copy = $field
        ->withField(new FieldPattern('description'))
        ->withType(HighlighterType::FastVector)
        ->withTags(HighlightTags::pair('<mark>', '</mark>'))
        ->withFragmentSize(150)
        ->withNumberOfFragments(3)
        ->withOrder(HighlightOrder::Score)
        ->withRequireFieldMatch(false)
        ->withHighlightQuery(new MatchQuery(new Field('description'), 'waterproof'))
        ->withMatchedFields([new Field('description'), new Field('description.stemmed')]);

    expect($copy)->toSerializeTo($everyOption)
        ->and($field)->toSerializeTo('{"title": {}}');
});

it('combines matched fields only with the fast vector highlighter', function (): void {
    new HighlightField(new FieldPattern('title'), HighlighterType::Unified, matchedFields: [new Field('title.stemmed')]);
})->throws(IncompatibleOptionsException::class, 'Only the fast vector highlighter combines matched fields.');

it('rejects a negative fragment size or number of fragments', function (?int $fragmentSize, ?int $numberOfFragments): void {
    new HighlightField(new FieldPattern('title'), fragmentSize: $fragmentSize, numberOfFragments: $numberOfFragments);
})->with([[-1, null], [null, -1]])->throws(ValueOutOfRangeException::class);
