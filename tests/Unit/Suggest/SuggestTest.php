<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\DuplicateKeyException;
use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidNameException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Suggest\CompletionSuggester;
use Mezinn\ElasticsearchQueryBuilder\Suggest\Suggest;
use Mezinn\ElasticsearchQueryBuilder\Suggest\TermSuggester;

it('serializes the suggesters by name', function (): void {
    $suggest = new Suggest([
        'spelling' => new TermSuggester('shoos', new Field('title')),
        'completion' => new CompletionSuggester('sho', new Field('suggest')),
    ]);

    expect($suggest)->toSerializeTo(<<<'JSON'
        {
            "spelling": {"text": "shoos", "term": {"field": "title"}},
            "completion": {"prefix": "sho", "completion": {"field": "suggest"}}
        }
        JSON);
});

it('serializes no suggesters to an empty object', function (): void {
    expect(new Suggest())->toSerializeTo('{}');
});

it('copies itself with a suggester added or removed', function (): void {
    $suggest = new Suggest(['spelling' => new TermSuggester('shoos', new Field('title'))]);

    expect($suggest->with('completion', new CompletionSuggester('sho', new Field('suggest')))->without('spelling'))
        ->toSerializeTo('{"completion": {"prefix": "sho", "completion": {"field": "suggest"}}}')
        ->and($suggest)->toSerializeTo('{"spelling": {"text": "shoos", "term": {"field": "title"}}}');
});

it('does not replace a suggester silently', function (): void {
    (new Suggest(['spelling' => new TermSuggester('shoos', new Field('title'))]))->with('spelling', new TermSuggester('bots', new Field('title')));
})->throws(DuplicateKeyException::class, '"spelling" is already in the suggesters.');

it('needs a name for every suggester', function (array $suggesters): void {
    new Suggest($suggesters);
})->with([
    'list' => [[new TermSuggester('shoos', new Field('title'))]],
    'empty' => [['' => new TermSuggester('shoos', new Field('title'))]],
])->throws(InvalidNameException::class);
