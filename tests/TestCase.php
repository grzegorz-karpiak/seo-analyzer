<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\MockObject\MockObject;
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
     * @return MockObject&ClientInterface
     */
    public function getClientMock(?string $response = null, array $redirects = ['https://redirect.example.org']): MockObject
    {
        if ($response === null || $response === '') {
            $response = (string) file_get_contents(__DIR__ . '/data/test.html');
        }
        $stream = $this->getMockBuilder(StreamInterface::class)->disableOriginalConstructor()->getMock();
        $stream->method('getContents')->willReturn($response);
        $responseMock = $this->getMockBuilder(ResponseInterface::class)->getMock();
        $responseMock->method('getBody')->willReturn($stream);
        $responseMock->method('getStatusCode')->willReturn(200);
        $clientMock = $this->createMockForIntersectionOfInterfaces([
            ClientInterface::class,
            RedirectHistoryAwareInterface::class,
        ]);
        $clientMock->method('get')->willReturn($responseMock);
        $clientMock->method('getRedirectHistory')->willReturn($redirects);
        if (!$clientMock instanceof ClientInterface) {
            throw new \LogicException('Expected the client mock to implement ClientInterface.');
        }
        return $clientMock;
    }
}
