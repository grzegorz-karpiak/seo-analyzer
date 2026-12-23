<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient\Exception;

/**
 * Stable, machine-readable error codes.
 *
 * The string values are public API: add a case for a new failure, but never
 * rename or repurpose an existing one. Consumers match on the value, not on the
 * exception message.
 */
enum ErrorCode: string
{
    // Input failures.
    case INPUT_INVALID_URL = 'input.invalid_url';
    case INPUT_SCHEME_NOT_ALLOWED = 'input.scheme_not_allowed';
    case INPUT_CREDENTIALS_NOT_ALLOWED = 'input.credentials_not_allowed';

    // Network and response failures.
    case HTTP_DESTINATION_DENIED = 'http.destination_denied';
    case HTTP_REDIRECT_POLICY = 'http.redirect_policy';
    case HTTP_TIMEOUT = 'http.timeout';
    case HTTP_NETWORK_FAILURE = 'http.network_failure';
    case HTTP_RESPONSE_TOO_LARGE = 'http.response_too_large';
    case HTTP_UNSUPPORTED_CONTENT_TYPE = 'http.unsupported_content_type';
    case HTTP_RESPONSE_STATUS = 'http.response_status';

    // Parser and rule failures.
    case PARSER_FAILURE = 'parser.failure';
    case RULE_FAILURE = 'rule.failure';
    case RULE_INVALID_CONFIG = 'rule.invalid_config';
}
