<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use SeoAnalyzer\Cache;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\RedirectHistoryAwareInterface;

abstract class TestCase extends PhpUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new Cache())->clear();
    }

    /**
     * @param string|null $response Response body content to be returned
     * @param string[] $redirects Redirect history to be returned
     */
    public function getClientMock(?string $response = null, array $redirects = ['https://redirect.example.org']): ClientInterface&Stub
    {
        if ($response === null || $response === '') {
            $response = (string) file_get_contents(__DIR__ . '/data/test.html');
        }
        $stream = self::getStubBuilder(StreamInterface::class)->disableOriginalConstructor()->getStub();
        $stream->method('getContents')->willReturn($response);
        $responseStub = self::getStubBuilder(ResponseInterface::class)->getStub();
        $responseStub->method('getBody')->willReturn($stream);
        $responseStub->method('getStatusCode')->willReturn(200);
        $clientStub = self::createStubForIntersectionOfInterfaces([
            ClientInterface::class,
            RedirectHistoryAwareInterface::class,
        ]);
        $clientStub->method('get')->willReturn($responseStub);
        $clientStub->method('getRedirectHistory')->willReturn($redirects);
        if (!$clientStub instanceof ClientInterface) {
            throw new \LogicException('Expected the client stub to implement ClientInterface.');
        }
        return $clientStub;
    }
}
