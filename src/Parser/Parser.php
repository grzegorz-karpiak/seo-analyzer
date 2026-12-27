<?php

declare(strict_types=1);

namespace SeoAnalyzer\Parser;

class Parser extends AbstractParser implements ParserExtensionInterface
{
    /**
     * @inheritDoc
     * @return array<string, string>
     */
    public function getMeta(): array
    {
        $meta = [];
        foreach ($this->getDomElements('meta') as $item) {
            $meta[$item->getAttribute('name')] = trim($item->getAttribute('content'));
        }
        return $meta;
    }

    /**
     * @inheritDoc
     * @return array<string, list<string>>
     */
    public function getHeaders(): array
    {
        $headers = [];
        for ($x = 1; $x <= 5; $x++) {
            foreach ($this->getDomElements('h' . $x) as $item) {
                $headers['h' . $x][] = trim($item->nodeValue ?? '');
            }
        }
        return $headers;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        $title = $this->getDomElements('title')->item(0);
        return $title !== null ? trim($title->nodeValue ?? '') : '';
    }

    /**
     * @inheritDoc
     * @return list<string>
     */
    public function getAlts(): array
    {
        $alts = [];
        foreach ($this->getDomElements('img') as $img) {
            $alts[] = trim($img->getAttribute('alt'));
        }
        return $alts;
    }

    /**
     * @inheritDoc
     */
    public function getText(): string
    {
        $this->removeTags('script');
        $this->removeTags('style');
        $html = $this->dom->saveHTML();
        if ($html === false) {
            return '';
        }
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return preg_replace('!\s+!', ' ', $text) ?? '';
    }

    /**
     * @inheritDoc
     */
    public function getCanonical(): ?string
    {
        $canonical = $this->dom->getElementsByTagName('link');
        foreach ($canonical as $link) {
            if (strtolower($link->getAttribute('rel')) === 'canonical') {
                $href = trim($link->getAttribute('href'));
                return $href !== '' ? $href : null;
            }
        }
        return null;
    }

    /**
     * @inheritDoc
     */
    public function getRobotsDirectives(): array
    {
        $directives = [];
        foreach ($this->getDomElements('meta') as $item) {
            $name = strtolower($item->getAttribute('name'));
            if ($name !== 'robots') {
                continue;
            }
            $content = strtolower($item->getAttribute('content'));
            foreach (explode(',', $content) as $token) {
                $token = trim($token);
                if ($token !== '' && !in_array($token, $directives, true)) {
                    $directives[] = $token;
                }
            }
        }
        return $directives;
    }

    /**
     * @inheritDoc
     */
    public function getLanguage(): ?string
    {
        $root = $this->dom->documentElement;
        if ($root === null) {
            return null;
        }
        $lang = $root->getAttribute('lang');
        return $lang !== '' ? $lang : null;
    }

    /**
     * @inheritDoc
     */
    public function getLinks(): array
    {
        $links = [];
        foreach ($this->getDomElements('a') as $anchor) {
            $href = trim($anchor->getAttribute('href'));
            $text = trim($anchor->nodeValue ?? '');
            if (!in_array(['href' => $href, 'text' => $text], $links, true)) {
                $links[] = ['href' => $href, 'text' => $text];
            }
        }
        return $links;
    }
}
