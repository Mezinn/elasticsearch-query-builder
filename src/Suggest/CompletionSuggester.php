<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Suggest;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\Query\Fuzziness;
use Mezinn\ElasticsearchQueryBuilder\Size;

/**
 * Completes the prefix from a "completion" field, as you type.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/search-suggesters.html#completion-suggester
 */
final readonly class CompletionSuggester implements Suggester
{
    /**
     * @param ?Size $size the number of suggestions
     * @param ?bool $skipDuplicates leave out suggestions with the same text
     * @param ?Fuzziness $fuzziness completes prefixes with typos too
     *
     * @throws EmptyValueException
     */
    public function __construct(
        private string $prefix,
        private Field $field,
        private ?Size $size = null,
        private ?bool $skipDuplicates = null,
        private ?Fuzziness $fuzziness = null,
    ) {
        if ($prefix === '') {
            throw EmptyValueException::option('completion prefix');
        }
    }

    public function withPrefix(string $prefix): self
    {
        return new self($prefix, $this->field, $this->size, $this->skipDuplicates, $this->fuzziness);
    }

    public function withField(Field $field): self
    {
        return new self($this->prefix, $field, $this->size, $this->skipDuplicates, $this->fuzziness);
    }

    public function withSize(?Size $size): self
    {
        return new self($this->prefix, $this->field, $size, $this->skipDuplicates, $this->fuzziness);
    }

    public function withSkipDuplicates(?bool $skipDuplicates): self
    {
        return new self($this->prefix, $this->field, $this->size, $skipDuplicates, $this->fuzziness);
    }

    public function withFuzziness(?Fuzziness $fuzziness): self
    {
        return new self($this->prefix, $this->field, $this->size, $this->skipDuplicates, $fuzziness);
    }

    /**
     * @return array{prefix: string, completion: array{field: non-empty-string, size?: int, skip_duplicates?: bool, fuzzy?: array{fuzziness: int|string}}}
     */
    public function toArray(): array
    {
        $completion = ['field' => $this->field->name];

        if ($this->size !== null) {
            $completion['size'] = $this->size->value;
        }

        if ($this->skipDuplicates !== null) {
            $completion['skip_duplicates'] = $this->skipDuplicates;
        }

        if ($this->fuzziness !== null) {
            $completion['fuzzy'] = ['fuzziness' => $this->fuzziness->value];
        }

        return ['prefix' => $this->prefix, 'completion' => $completion];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
