<?php

declare(strict_types=1);

use Mezinn\ElasticsearchQueryBuilder\Exception\InvalidFieldException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;

it('accepts field names', function (string $name): void {
    expect((new Field($name))->name)->toBe($name);
})->with(['title', 'title.raw', 'variants.color', '_id', '@timestamp', 'product name']);

it('rejects malformed field names', function (string $name): void {
    new Field($name);
})->with(['', ' ', '.title', 'title.', 'title..raw', 'title*', 'title^2', ' title', "title\n"])
    ->throws(InvalidFieldException::class);

it('accepts field patterns', function (string $pattern): void {
    expect((new FieldPattern($pattern))->pattern)->toBe($pattern);
})->with(['title', '*', 'title.*', '*.name', 'name_*']);

it('rejects malformed field patterns', function (string $pattern): void {
    new FieldPattern($pattern);
})->with(['', '.*', 'title.', 'title..*', 'title^2', ' *'])
    ->throws(InvalidFieldException::class);

it('turns a field into a pattern that matches only that field', function (): void {
    expect(FieldPattern::fromField(new Field('title.raw'))->pattern)->toBe('title.raw');
});
