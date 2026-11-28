<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Highlight;

use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Exception\ValueOutOfRangeException;
use Mezinn\ElasticsearchQueryBuilder\Field;
use Mezinn\ElasticsearchQueryBuilder\FieldPattern;
use Mezinn\ElasticsearchQueryBuilder\Node;
use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use stdClass;

/**
 * A field to highlight, with options that override those of the highlight.
 */
final readonly class HighlightField implements Node
{
    /**
     * @param ?int $fragmentSize the length of a fragment in characters
     * @param ?int $numberOfFragments 0 highlights the whole field instead of fragments
     * @param ?Query $highlightQuery highlights the terms of this query instead of the search query
     * @param list<Field> $matchedFields fields whose matches also highlight this one; fast vector highlighter only
     *
     * @throws ValueOutOfRangeException
     * @throws IncompatibleOptionsException
     */
    public function __construct(
        public FieldPattern $field,
        private ?HighlighterType $type = null,
        private ?HighlightTags $tags = null,
        private ?int $fragmentSize = null,
        private ?int $numberOfFragments = null,
        private ?HighlightOrder $order = null,
        private ?bool $requireFieldMatch = null,
        private ?Query $highlightQuery = null,
        private array $matchedFields = [],
    ) {
        if ($fragmentSize !== null && $fragmentSize < 0) {
            throw ValueOutOfRangeException::negative('fragment size', $fragmentSize);
        }

        if ($numberOfFragments !== null && $numberOfFragments < 0) {
            throw ValueOutOfRangeException::negative('number of fragments', $numberOfFragments);
        }

        if ($matchedFields !== [] && $type !== HighlighterType::FastVector) {
            throw IncompatibleOptionsException::because('Only the fast vector highlighter combines matched fields.');
        }
    }

    public function withField(FieldPattern $field): self
    {
        return new self($field, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withType(?HighlighterType $type): self
    {
        return new self($this->field, $type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withTags(?HighlightTags $tags): self
    {
        return new self($this->field, $this->type, $tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withFragmentSize(?int $fragmentSize): self
    {
        return new self($this->field, $this->type, $this->tags, $fragmentSize, $this->numberOfFragments, $this->order, $this->requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withNumberOfFragments(?int $numberOfFragments): self
    {
        return new self($this->field, $this->type, $this->tags, $this->fragmentSize, $numberOfFragments, $this->order, $this->requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withOrder(?HighlightOrder $order): self
    {
        return new self($this->field, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $order, $this->requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withRequireFieldMatch(?bool $requireFieldMatch): self
    {
        return new self($this->field, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $requireFieldMatch, $this->highlightQuery, $this->matchedFields);
    }

    public function withHighlightQuery(?Query $highlightQuery): self
    {
        return new self($this->field, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->requireFieldMatch, $highlightQuery, $this->matchedFields);
    }

    /**
     * @param list<Field> $matchedFields
     */
    public function withMatchedFields(array $matchedFields): self
    {
        return new self($this->field, $this->type, $this->tags, $this->fragmentSize, $this->numberOfFragments, $this->order, $this->requireFieldMatch, $this->highlightQuery, $matchedFields);
    }

    /**
     * @return non-empty-array<non-empty-string, stdClass|array{type?: value-of<HighlighterType>, pre_tags?: non-empty-list<string>, post_tags?: non-empty-list<string>, fragment_size?: int, number_of_fragments?: int, order?: value-of<HighlightOrder>, require_field_match?: bool, highlight_query?: array<string, mixed>, matched_fields?: non-empty-list<non-empty-string>}>
     */
    public function toArray(): array
    {
        $options = [];

        if ($this->type !== null) {
            $options['type'] = $this->type->value;
        }

        if ($this->tags !== null) {
            $options['pre_tags'] = $this->tags->preTags;
            $options['post_tags'] = $this->tags->postTags;
        }

        if ($this->fragmentSize !== null) {
            $options['fragment_size'] = $this->fragmentSize;
        }

        if ($this->numberOfFragments !== null) {
            $options['number_of_fragments'] = $this->numberOfFragments;
        }

        if ($this->order !== null) {
            $options['order'] = $this->order->value;
        }

        if ($this->requireFieldMatch !== null) {
            $options['require_field_match'] = $this->requireFieldMatch;
        }

        if ($this->highlightQuery !== null) {
            $options['highlight_query'] = $this->highlightQuery->toArray();
        }

        if ($this->matchedFields !== []) {
            $options['matched_fields'] = array_map(static fn(Field $field): string => $field->name, $this->matchedFields);
        }

        return [$this->field->pattern => $options === [] ? new stdClass() : $options];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
