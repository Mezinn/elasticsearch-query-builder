<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Script;

use Mezinn\ElasticsearchQueryBuilder\Exception\EmptyValueException;
use Mezinn\ElasticsearchQueryBuilder\Exception\IncompatibleOptionsException;
use Mezinn\ElasticsearchQueryBuilder\Node;

/**
 * An inline script with its source, or a stored script referred to by its id.
 *
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/modules-scripting-using.html
 */
final readonly class Script implements Node
{
    /**
     * @throws EmptyValueException
     * @throws IncompatibleOptionsException
     */
    private function __construct(
        private string $sourceOrId,
        private bool $stored,
        private ?ScriptLanguage $language,
        private ScriptParameters $parameters,
    ) {
        if ($sourceOrId === '') {
            throw EmptyValueException::option($stored ? 'stored script id' : 'script source');
        }

        if ($stored && $language !== null) {
            throw IncompatibleOptionsException::because('A stored script has its language stored with it.');
        }
    }

    /**
     * @throws EmptyValueException
     */
    public static function source(string $source, ?ScriptLanguage $language = null, ScriptParameters $parameters = new ScriptParameters()): self
    {
        return new self($source, false, $language, $parameters);
    }

    /**
     * @throws EmptyValueException
     */
    public static function stored(string $id, ScriptParameters $parameters = new ScriptParameters()): self
    {
        return new self($id, true, null, $parameters);
    }

    /**
     * @throws IncompatibleOptionsException
     */
    public function withLanguage(?ScriptLanguage $language): self
    {
        return new self($this->sourceOrId, $this->stored, $language, $this->parameters);
    }

    public function withParameters(ScriptParameters $parameters): self
    {
        return new self($this->sourceOrId, $this->stored, $this->language, $parameters);
    }

    /**
     * @return array{source?: string, id?: string, lang?: value-of<ScriptLanguage>, params?: non-empty-array<non-empty-string, int|float|string|bool|null|list<int|float|string|bool|null>>}
     */
    public function toArray(): array
    {
        $script = $this->stored ? ['id' => $this->sourceOrId] : ['source' => $this->sourceOrId];

        if ($this->language !== null) {
            $script['lang'] = $this->language->value;
        }

        $parameters = $this->parameters->toArray();

        if ($parameters !== []) {
            $script['params'] = $parameters;
        }

        return $script;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
