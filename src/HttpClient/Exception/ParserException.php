<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient\Exception;

use RuntimeException;
use SeoAnalyzer\HttpClient\ErrorCodeAwareInterface;
use Throwable;

/**
 * Document parser failure; the error code is one of the parser.* codes.
 */
class ParserException extends RuntimeException implements ErrorCodeAwareInterface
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
