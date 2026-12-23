<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient\Exception;

use InvalidArgumentException;
use SeoAnalyzer\HttpClient\ErrorCodeAwareInterface;
use Throwable;

/**
 * Invalid user input (URL, file or console argument); the error code is one of
 * the input.* codes.
 */
class InputException extends InvalidArgumentException implements ErrorCodeAwareInterface
{
    public function __construct(
        string $message,
        private readonly ErrorCode $errorCode,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function errorCode(): ErrorCode
    {
        return $this->errorCode;
    }
}
