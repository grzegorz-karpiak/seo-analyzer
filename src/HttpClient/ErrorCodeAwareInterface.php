<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use SeoAnalyzer\HttpClient\Exception\ErrorCode;

/**
 * Exposes the stable, machine-readable error code of an exception.
 *
 * This is the contract consumers read. The exception message stays
 * human-readable and may be localized, and Exception::getCode() is not the
 * error code.
 */
interface ErrorCodeAwareInterface
{
    /**
     * Returns the stable error code of this failure.
     */
    public function errorCode(): ErrorCode;
}
