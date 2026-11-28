<?php

declare(strict_types=1);

use Pest\Expectation;

/*
 * Compares the JSON of a node with the expected document, key order and number types included.
 * The expected document is normalised first, so it can be indented for readability.
 */
expect()->extend('toSerializeTo', function (string $json): Expectation {
    $flags = JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    expect(json_encode($this->value, $flags))
        ->toBe(json_encode(json_decode($json, false, 512, JSON_THROW_ON_ERROR), $flags));

    return $this;
});
