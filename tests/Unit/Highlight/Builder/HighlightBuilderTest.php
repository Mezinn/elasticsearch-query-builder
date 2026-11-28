<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyCollectionException;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Highlight\Builder\HighlightBuilder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightEncoder;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlighterType;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightField;
use Mezinn\ElasticsearchQueryBuilder\Highlight\HighlightOrder;
use Mezinn\ElasticsearchQueryBuilder\Query\Builder\MultiMatchQueryBuilder;

it('builds every option', function (): void {
    $highlight = HighlightBuilder::create()
        ->field('title', numberOfFragments: 0)
        ->field('description', fragmentSize: 150, numberOfFragments: 3)
        ->highlightField(new HighlightField(new FieldPattern('reviews.*'), HighlighterType::Plain))
        ->type(HighlighterType::Unified)
        ->tags('<mark>', '</mark>')
        ->fragmentSize(100)
        ->numberOfFragments(2)
        ->order(HighlightOrder::Score)
        ->encoder(HighlightEncoder::Html)
        ->requireFieldMatch(false)
        ->highlightQuery(MultiMatchQueryBuilder::create('waterproof')->field('title')->field('description'))
        ->build();

    expect($highlight)->toSerializeTo(<<<'JSON'
        {
            "type": "unified",
            "pre_tags": ["<mark>"],
            "post_tags": ["</mark>"],
            "fragment_size": 100,
            "number_of_fragments": 2,
            "order": "score",
            "encoder": "html",
            "require_field_match": false,
            "highlight_query": {"multi_match": {"query": "waterproof", "fields": ["title", "description"]}},
            "fields": {
                "title": {"number_of_fragments": 0},
                "description": {"fragment_size": 150, "number_of_fragments": 3},
                "reviews.*": {"type": "plain"}
            }
        }
        JSON);
});

it('leaves the builder it was called on as it was', function (): void {
    $title = HighlightBuilder::create()->field('title');

    expect($title->field('description')->build())->toSerializeTo('{"fields": {"title": {}, "description": {}}}')
        ->and($title->build())->toSerializeTo('{"fields": {"title": {}}}');
});

it('checks the highlight when built', function (HighlightBuilder $builder, string $exception): void {
    expect(static fn(): mixed => $builder->build())->toThrow($exception);
})->with([
    'without fields' => [HighlightBuilder::create(), EmptyCollectionException::class],
    'with a field twice' => [HighlightBuilder::create()->field('title')->field('title'), DuplicateKeyException::class],
]);
