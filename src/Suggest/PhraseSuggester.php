<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Size;

/**
 * Suggests corrections of the whole text, weighing terms by how often they occur together.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-suggesters.html#phrase-suggester
 */
final readonly class PhraseSuggester implements Suggester
{
    /**
     * @param ?Size $size the number of suggestions
     * @param ?int $gramSize the largest shingle in the field, if it is indexed with shingles
     * @param ?float $maxErrors how many terms may be misspelled: a number from 1, or a share below 1
     * @param ?float $confidence suggestions must score this many times higher than the text itself
     *
     * @throws EmptyValueException
     * @throws ValueOutOfRangeException
     */
    public function __construct(
        private string $text,
        private Field $field,
        private ?Size $size = null,
        private ?int $gramSize = null,
        private ?float $maxErrors = null,
        private ?float $confidence = null,
        private ?SuggestionHighlight $highlight = null,
        private ?string $analyzer = null,
    ) {
        if ($text === '') {
            throw EmptyValueException::option('suggest text');
        }

        if ($gramSize !== null && $gramSize < 1) {
            throw ValueOutOfRangeException::notPositive('gram size', $gramSize);
        }

        if ($maxErrors !== null && (!is_finite($maxErrors) || $maxErrors <= 0)) {
            throw ValueOutOfRangeException::notPositive('maximum number of errors', $maxErrors);
        }

        if ($confidence !== null && (!is_finite($confidence) || $confidence < 0)) {
            throw ValueOutOfRangeException::negative('confidence', $confidence);
        }

        if ($analyzer === '') {
            throw EmptyValueException::option('analyzer');
        }
    }

    public function withText(string $text): self
    {
        return new self($text, $this->field, $this->size, $this->gramSize, $this->maxErrors, $this->confidence, $this->highlight, $this->analyzer);
    }

    public function withField(Field $field): self
    {
        return new self($this->text, $field, $this->size, $this->gramSize, $this->maxErrors, $this->confidence, $this->highlight, $this->analyzer);
    }

    public function withSize(?Size $size): self
    {
        return new self($this->text, $this->field, $size, $this->gramSize, $this->maxErrors, $this->confidence, $this->highlight, $this->analyzer);
    }

    public function withGramSize(?int $gramSize): self
    {
        return new self($this->text, $this->field, $this->size, $gramSize, $this->maxErrors, $this->confidence, $this->highlight, $this->analyzer);
    }

    public function withMaxErrors(?float $maxErrors): self
    {
        return new self($this->text, $this->field, $this->size, $this->gramSize, $maxErrors, $this->confidence, $this->highlight, $this->analyzer);
    }

    public function withConfidence(?float $confidence): self
    {
        return new self($this->text, $this->field, $this->size, $this->gramSize, $this->maxErrors, $confidence, $this->highlight, $this->analyzer);
    }

    public function withHighlight(?SuggestionHighlight $highlight): self
    {
        return new self($this->text, $this->field, $this->size, $this->gramSize, $this->maxErrors, $this->confidence, $highlight, $this->analyzer);
    }

    public function withAnalyzer(?string $analyzer): self
    {
        return new self($this->text, $this->field, $this->size, $this->gramSize, $this->maxErrors, $this->confidence, $this->highlight, $analyzer);
    }

    /**
     * @return array{text: string, phrase: array{field: non-empty-string, size?: int, gram_size?: int, max_errors?: float, confidence?: float, highlight?: array{pre_tag: string, post_tag: string}, analyzer?: string}}
     */
    public function toArray(): array
    {
        $phrase = ['field' => $this->field->name];

        if ($this->size !== null) {
            $phrase['size'] = $this->size->value;
        }

        if ($this->gramSize !== null) {
            $phrase['gram_size'] = $this->gramSize;
        }

        if ($this->maxErrors !== null) {
            $phrase['max_errors'] = $this->maxErrors;
        }

        if ($this->confidence !== null) {
            $phrase['confidence'] = $this->confidence;
        }

        if ($this->highlight !== null) {
            $phrase['highlight'] = $this->highlight->toArray();
        }

        if ($this->analyzer !== null) {
            $phrase['analyzer'] = $this->analyzer;
        }

        return ['text' => $this->text, 'phrase' => $phrase];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
