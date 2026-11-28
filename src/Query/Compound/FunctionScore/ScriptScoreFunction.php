<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Query\Compound\FunctionScore;

use Mezinn\ElasticsearchQueryBuilder\Query\Query;
use Mezinn\ElasticsearchQueryBuilder\Script\Script;

/**
 * Scores by the result of a script, which can read the query score as "_score".
 */
final readonly class ScriptScoreFunction implements ScoreFunction
{
    public function __construct(
        private Script $script,
        private ?Query $filter = null,
        private ?Weight $weight = null,
    ) {}

    public function withScript(Script $script): self
    {
        return new self($script, $this->filter, $this->weight);
    }

    public function withFilter(?Query $filter): self
    {
        return new self($this->script, $filter, $this->weight);
    }

    public function withWeight(?Weight $weight): self
    {
        return new self($this->script, $this->filter, $weight);
    }

    /**
     * @return array{script_score: array{script: array<string, mixed>}, filter?: array<string, mixed>, weight?: float}
     */
    public function toArray(): array
    {
        $function = ['script_score' => ['script' => $this->script->toArray()]];

        if ($this->filter !== null) {
            $function['filter'] = $this->filter->toArray();
        }

        if ($this->weight !== null) {
            $function['weight'] = $this->weight->value;
        }

        return $function;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
