<?php

declare(strict_types=1);

namespace Mezinn\ElasticsearchQueryBuilder\Script;

/**
 * @see https://www.elastic.co/guide/en/elasticsearch/reference/8.19/modules-scripting.html#scripting-available-languages
 */
enum ScriptLanguage: string
{
    case Painless = 'painless';
    case Expression = 'expression';
    case Mustache = 'mustache';
    case Java = 'java';
}
