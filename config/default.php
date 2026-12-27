<?php

declare(strict_types=1);

use SeoAnalyzer\Factor;

return [
    'locale' => 'en_GB',
    'factors' => [
        Factor::SSL,
        Factor::REDIRECT,
        Factor::CONTENT_SIZE,
        Factor::META,
        Factor::HEADERS,
        Factor::CONTENT_RATIO,
        [Factor::DENSITY_PAGE => 'keywordDensity'],
        [Factor::DENSITY_HEADERS => 'headersKeywordDensity'],
        Factor::ALTS,
        Factor::URL_LENGTH,
        Factor::LOAD_TIME,
        [Factor::KEYWORD_URL => 'keyword'],
        [Factor::KEYWORD_PATH => 'keyword'],
        [Factor::KEYWORD_TITLE => 'keyword'],
        [Factor::KEYWORD_DESCRIPTION => 'keyword'],
        Factor::KEYWORD_HEADERS,
        [Factor::KEYWORD_DENSITY => 'keywordDensity'],
        [Factor::CANONICAL => 'canonical'],
        [Factor::CANONICAL_ORIGIN => 'canonicalorigin'],
        [Factor::ROBOTS => 'robots'],
        [Factor::LANGUAGE => 'language'],
        [Factor::LINKS_INTERNAL => 'links.internal'],
        [Factor::LINKS_TEXT => 'links.text'],
        [Factor::X_ROBOTS_TAG => 'x_robots_tag'],
    ]
];
