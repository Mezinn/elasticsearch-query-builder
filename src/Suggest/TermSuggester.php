<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Size;

/**
 * Suggests corrections for each term of the text by edit distance.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-suggesters.html#term-suggester
 */
final readonly class TermSuggester implements Suggester
{
    /**
     * @param ?Size $size the number of corrections per term
     * @param ?int $maxEdits how far a correction may be from the term: 1 or 2
     * @param ?int $prefixLength how many leading characters a correction shares with the term
     * @param ?int $minWordLength terms shorter than this get no corrections
     *
     * @throws EmptyValueException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private string $text,
        private Field $field,
        private ?Size $size = null,
        private ?SuggestMode $mode = null,
        private ?SuggestSort $sort = null,
        private ?int $maxEdits = null,
        private ?int $prefixLength = null,
        private ?int $minWordLength = null,
        private ?string $analyzer = null,
    ) {
        if ($text === '') {
            throw EmptyValueException::option('suggest text');
        }

        if ($maxEdits !== null && $maxEdits !== 1 && $maxEdits !== 2) {
            throw ValueOutOfRangeException::notBetween('maximum number of edits', $maxEdits, 1, 2);
        }

        if ($prefixLength !== null && $prefixLength < 0) {
            throw ValueOutOfRangeException::negative('prefix length', $prefixLength);
        }

        if ($minWordLength !== null && $minWordLength < 1) {
            throw ValueOutOfRangeException::notPositive('minimum word length', $minWordLength);
        }

        if ($analyzer === '') {
            throw EmptyValueException::option('analyzer');
        }
    }

    public function withText(string $text): self
    {
        return new self($text, $this->field, $this->size, $this->mode, $this->sort, $this->maxEdits, $this->prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withField(Field $field): self
    {
        return new self($this->text, $field, $this->size, $this->mode, $this->sort, $this->maxEdits, $this->prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withSize(?Size $size): self
    {
        return new self($this->text, $this->field, $size, $this->mode, $this->sort, $this->maxEdits, $this->prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withMode(?SuggestMode $mode): self
    {
        return new self($this->text, $this->field, $this->size, $mode, $this->sort, $this->maxEdits, $this->prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withSort(?SuggestSort $sort): self
    {
        return new self($this->text, $this->field, $this->size, $this->mode, $sort, $this->maxEdits, $this->prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withMaxEdits(?int $maxEdits): self
    {
        return new self($this->text, $this->field, $this->size, $this->mode, $this->sort, $maxEdits, $this->prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withPrefixLength(?int $prefixLength): self
    {
        return new self($this->text, $this->field, $this->size, $this->mode, $this->sort, $this->maxEdits, $prefixLength, $this->minWordLength, $this->analyzer);
    }

    public function withMinWordLength(?int $minWordLength): self
    {
        return new self($this->text, $this->field, $this->size, $this->mode, $this->sort, $this->maxEdits, $this->prefixLength, $minWordLength, $this->analyzer);
    }

    public function withAnalyzer(?string $analyzer): self
    {
        return new self($this->text, $this->field, $this->size, $this->mode, $this->sort, $this->maxEdits, $this->prefixLength, $this->minWordLength, $analyzer);
    }

    /**
     * @return array{text: string, term: array{field: non-empty-string, size?: int, suggest_mode?: value-of<SuggestMode>, sort?: value-of<SuggestSort>, max_edits?: int, prefix_length?: int, min_word_length?: int, analyzer?: string}}
     */
    public function toArray(): array
    {
        $term = ['field' => $this->field->name];

        if ($this->size !== null) {
            $term['size'] = $this->size->value;
        }

        if ($this->mode !== null) {
            $term['suggest_mode'] = $this->mode->value;
        }

        if ($this->sort !== null) {
            $term['sort'] = $this->sort->value;
        }

        if ($this->maxEdits !== null) {
            $term['max_edits'] = $this->maxEdits;
        }

        if ($this->prefixLength !== null) {
            $term['prefix_length'] = $this->prefixLength;
        }

        if ($this->minWordLength !== null) {
            $term['min_word_length'] = $this->minWordLength;
        }

        if ($this->analyzer !== null) {
            $term['analyzer'] = $this->analyzer;
        }

        return ['text' => $this->text, 'term' => $term];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
