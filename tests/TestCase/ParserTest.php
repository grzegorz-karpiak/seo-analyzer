<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Examples\CustomParser;
use SeoAnalyzer\Parser\Parser;
use Tests\TestCase;

final class ParserTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new Parser((string) file_get_contents(__DIR__ . '/../data/test.html'));
    }

    public function testGetMetaPass(): void
    {
        self::assertStringContainsString(
            '{"":"","description":"Some good, valid and proper testing description for our test site","viewport":"',
            (string) json_encode($this->parser->getMeta())
        );
    }

    public function testGetHeadersPass(): void
    {
        self::assertStringContainsString(
            '{"h1":["Header tells about testing"],"h2":["We like testing","Search engine optimization"],"h3":["',
            (string) json_encode($this->parser->getHeaders())
        );
    }

    public function testGetTitlePass(): void
    {
        self::assertSame('Testing title', $this->parser->getTitle());
    }

    public function testGetAltsPass(): void
    {
        self::assertStringContainsString(
            '["see me testing","check it out","description of image"]',
            (string) json_encode($this->parser->getAlts())
        );
    }

    public function testGetTextPass(): void
    {
        $text = $this->parser->getText();
        self::assertSame(3849, strlen($text));
        self::assertStringContainsString('results—often', $text);
        self::assertStringContainsString('Testing title Header tells about testing We like testing Search engine', $text);
        self::assertStringContainsString('SEO may target different kinds of search, including image search, video search', $text);
        self::assertStringContainsString('increase its relevance to specific keywords and to remove barriers', $text);
        self::assertStringNotContainsString('alert', $text);
        self::assertStringNotContainsString('testAlert', $text);
        self::assertStringNotContainsString('<html>', $text);
        self::assertStringNotContainsString('<style>', $text);
        self::assertStringNotContainsString('<script>', $text);
        self::assertStringNotContainsString('<h2>', $text);
    }

    public function testExampleCustomParserGetAltsPass(): void
    {
        $parser = new CustomParser((string) file_get_contents(__DIR__ . '/../data/test.html'));
        self::assertStringContainsString(
            '[{"alt":"see me testing","src":"image.jpg"},{"alt":"check it out","src":"image.jpg"},{"alt":"description',
            (string) json_encode($parser->getAltsWithSources())
        );
    }

    public function testGetCanonicalPass(): void
    {
        $html = '<html><head><link rel="canonical" href="https://example.com/page" /></head><body></body></html>';
        $parser = new Parser($html);
        self::assertSame('https://example.com/page', $parser->getCanonical());
    }

    public function testGetCanonicalMissingReturnsNull(): void
    {
        $parser = new Parser('<html><head></head><body></body></html>');
        self::assertNull($parser->getCanonical());
    }

    public function testGetRobotsDirectivesPass(): void
    {
        $html = '<html><head><meta name="robots" content="noindex, nofollow" /></head><body></body></html>';
        $parser = new Parser($html);
        self::assertSame(['noindex', 'nofollow'], $parser->getRobotsDirectives());
    }

    public function testGetRobotsDirectivesMissingReturnsEmpty(): void
    {
        $parser = new Parser('<html><head></head><body></body></html>');
        self::assertSame([], $parser->getRobotsDirectives());
    }

    public function testGetLanguagePass(): void
    {
        $parser = new Parser('<html lang="pl-PL"><head></head><body></body></html>');
        self::assertSame('pl-PL', $parser->getLanguage());
    }

    public function testGetLanguageMissingReturnsNull(): void
    {
        $parser = new Parser('<html><head></head><body></body></html>');
        self::assertNull($parser->getLanguage());
    }

    public function testGetLinksPass(): void
    {
        $html = '<html><body><a href="/page1">One</a><a href="https://example.com/page2">Two</a></body></html>';
        $parser = new Parser($html);
        self::assertSame([
            ['href' => '/page1', 'text' => 'One'],
            ['href' => 'https://example.com/page2', 'text' => 'Two'],
        ], $parser->getLinks());
    }

    public function testGetLinksMissingReturnsEmpty(): void
    {
        $parser = new Parser('<html><body></body></html>');
        self::assertSame([], $parser->getLinks());
    }
}
