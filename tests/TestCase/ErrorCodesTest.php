<?php

declare(strict_types=1);

namespace Tests\TestCase;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use SeoAnalyzer\HttpClient\ErrorCodeAwareInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\HttpClient\Exception\ParserException;
use SeoAnalyzer\HttpClient\Exception\RuleException;
use Tests\TestCase;

final class ErrorCodesTest extends TestCase
{
    /**
     * @return array<string, array{ErrorCode, string}>
     */
    public static function errorCodeProvider(): array
    {
        return [
            'invalid url' => [ErrorCode::INPUT_INVALID_URL, 'input.invalid_url'],
            'scheme not allowed' => [ErrorCode::INPUT_SCHEME_NOT_ALLOWED, 'input.scheme_not_allowed'],
            'credentials not allowed' => [ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED, 'input.credentials_not_allowed'],
            'destination denied' => [ErrorCode::HTTP_DESTINATION_DENIED, 'http.destination_denied'],
            'redirect policy' => [ErrorCode::HTTP_REDIRECT_POLICY, 'http.redirect_policy'],
            'timeout' => [ErrorCode::HTTP_TIMEOUT, 'http.timeout'],
            'network failure' => [ErrorCode::HTTP_NETWORK_FAILURE, 'http.network_failure'],
            'response too large' => [ErrorCode::HTTP_RESPONSE_TOO_LARGE, 'http.response_too_large'],
            'unsupported content type' => [ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE, 'http.unsupported_content_type'],
            'response status' => [ErrorCode::HTTP_RESPONSE_STATUS, 'http.response_status'],
            'parser failure' => [ErrorCode::PARSER_FAILURE, 'parser.failure'],
            'rule failure' => [ErrorCode::RULE_FAILURE, 'rule.failure'],
            'invalid rule config' => [ErrorCode::RULE_INVALID_CONFIG, 'rule.invalid_config'],
        ];
    }

    #[DataProvider('errorCodeProvider')]
    public function testErrorCodeKeepsItsWireValue(ErrorCode $errorCode, string $wireValue): void
    {
        self::assertSame($wireValue, $errorCode->value);
    }

    public function testErrorCodeValuesAreUniqueAndNamespaced(): void
    {
        $values = array_map(static fn (ErrorCode $code): string => $code->value, ErrorCode::cases());

        self::assertSame($values, array_values(array_unique($values)));
        foreach ($values as $value) {
            self::assertMatchesRegularExpression('/^(input|http|parser|rule)\.[a-z][a-z0-9_]*$/', $value);
        }
    }

    public function testHttpExceptionCarriesItsErrorCode(): void
    {
        $previous = new RuntimeException('Connection refused');
        $exception = new HttpException('Could not fetch the page.', ErrorCode::HTTP_TIMEOUT, $previous);

        self::assertInstanceOf(ErrorCodeAwareInterface::class, $exception);
        self::assertSame(ErrorCode::HTTP_TIMEOUT, $exception->errorCode());
        self::assertSame($previous, $exception->getPrevious());
        self::assertIsInt($exception->getCode());
    }

    public function testInputExceptionIsAnInvalidArgumentException(): void
    {
        $exception = new InputException('Invalid URL.', ErrorCode::INPUT_INVALID_URL);

        self::assertInstanceOf(InvalidArgumentException::class, $exception);
        self::assertInstanceOf(ErrorCodeAwareInterface::class, $exception);
        self::assertSame(ErrorCode::INPUT_INVALID_URL, $exception->errorCode());
    }

    public function testParserExceptionIsARuntimeException(): void
    {
        $exception = new ParserException('Could not parse the document.', ErrorCode::PARSER_FAILURE);

        self::assertInstanceOf(RuntimeException::class, $exception);
        self::assertInstanceOf(ErrorCodeAwareInterface::class, $exception);
        self::assertSame(ErrorCode::PARSER_FAILURE, $exception->errorCode());
    }

    public function testRuleExceptionIsARuntimeException(): void
    {
        $exception = new RuleException('Rule failed.', ErrorCode::RULE_FAILURE);

        self::assertInstanceOf(RuntimeException::class, $exception);
        self::assertInstanceOf(ErrorCodeAwareInterface::class, $exception);
        self::assertSame(ErrorCode::RULE_FAILURE, $exception->errorCode());

        $configException = new RuleException('Invalid rule config.', ErrorCode::RULE_INVALID_CONFIG);
        self::assertSame(ErrorCode::RULE_INVALID_CONFIG, $configException->errorCode());
    }
}
