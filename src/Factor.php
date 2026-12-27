<?php

declare(strict_types=1);

namespace SeoAnalyzer;

class Factor
{
    public const PAGE = 'page';
    public const PARSED = 'parsed';
    public const PATH = 'path';
    public const HOST = 'host';
    public const LENGTH = 'length';
    public const SSL = 'SSL';
    public const LOAD_TIME = 'loadTime';
    public const REDIRECT = 'redirect';
    public const HEADERS = 'headers';
    public const TEXT = 'text';
    public const ALTS = 'alts';
    public const HTML = 'html';
    public const SIZE = 'size';
    public const RATIO = 'ratio';
    public const DESCRIPTION = 'description';

    public const URL = 'url';
    public const URL_PARSED = self::URL . '.' . self::PARSED;
    public const URL_PARSED_SCHEME = self::URL . '.' . self::PARSED . '.scheme';
    public const URL_PARSED_PATH = self::URL . '.' . self::PARSED . '.' . self::PATH;
    public const URL_PARSED_HOST = self::URL . '.' . self::PARSED . '.' . self::HOST;
    public const URL_LENGTH = self::URL . '.' . self::LENGTH;

    public const META = 'meta';
    public const TITLE = 'title';
    public const META_META = self::META . '.' . self::META;
    public const META_TITLE = self::META . '.' . self::TITLE;
    public const META_DESCRIPTION = self::META . '.' . self::DESCRIPTION;

    public const CONTENT = 'content';
    public const CONTENT_HTML = self::CONTENT . '.' . self::HTML;
    public const CONTENT_SIZE = self::CONTENT . '.' . self::SIZE;
    public const CONTENT_RATIO = self::CONTENT . '.' . self::RATIO;

    public const DOCUMENT_URL = 'document.url';
    public const EXTENSION_DATA = 'extension.data';
    public const HTTP_HEADERS = 'http.headers';

    public const CANONICAL = 'extension.canonical';
    public const CANONICAL_ORIGIN = 'extension.canonicalOrigin';
    public const ROBOTS = 'extension.robots';
    public const LANGUAGE = 'extension.language';
    public const LINKS_INTERNAL = 'extension.linksInternal';
    public const LINKS_TEXT = 'extension.linksText';
    public const X_ROBOTS_TAG = 'http.x_robots_tag';

    public const DENSITY = 'density';
    public const DENSITY_PAGE = self::DENSITY . '.' . self::PAGE;
    public const DENSITY_HEADERS = self::DENSITY . '.' . self::HEADERS;

    public const KEYWORD = 'keyword';
    public const KEYWORDS = 'keywords';
    public const KEYWORD_URL = self::KEYWORD . '.' . self::URL;
    public const KEYWORD_PATH = self::KEYWORD . '.' . self::PATH;
    public const KEYWORD_TITLE = self::KEYWORD . '.' . self::TITLE;
    public const KEYWORD_DESCRIPTION = self::KEYWORD . '.' . self::DESCRIPTION;
    public const KEYWORD_HEADERS = self::KEYWORD . '.' . self::HEADERS;
    public const KEYWORD_DENSITY = self::KEYWORD . '.' . self::DENSITY;
}
