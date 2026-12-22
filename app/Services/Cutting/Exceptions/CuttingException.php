<?php

namespace App\Services\Cutting\Exceptions;

use DomainException;

/**
 * Base class for business-rule errors in the cutting domain. The service layer stays free of
 * framework code, so an error only says *what* went wrong: a message key with its parameters.
 * bootstrap/app.php turns it into a 422 JSON response in the language of the request.
 *
 * The English text is the exception message itself, for logs, tests and use without Laravel.
 */
class CuttingException extends DomainException
{
    /**
     * @param  string  $key  the text's name in lang/{en,ar}/messages.php
     * @param  string  $template  English text with :placeholders, the same as in lang/en/messages.php
     * @param  array<string, string|int>  $params  placeholder => value
     */
    public function __construct(
        public readonly string $key,
        string $template,
        public readonly array $params = [],
    ) {
        $values = [];
        foreach ($params as $name => $value) {
            $values[":{$name}"] = (string) $value;
        }

        parent::__construct(strtr($template, $values));
    }
}
