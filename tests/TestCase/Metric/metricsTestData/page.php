<?php

declare(strict_types=1);

use SeoAnalyzer\Metric\AbstractMetric;

return  [
    [
        'page.ssl',
        false,
        [
            'class' => '\SeoAnalyzer\Metric\Page\SSLMetric',
            'value' => false,
            'impact' => 3,
            'analysis' => 'You should use encrypted connection'
        ]
    ],
    [
        'page.ssl',
        true,
        [
            'class' => '\SeoAnalyzer\Metric\Page\SSLMetric',
            'value' => true,
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],

    [
        'page.content.size',
        4795,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\SizeMetric',
            'value' => 4795,
            'impact' => 0,
            'analysis' => 'The size of your page is ok'
        ]
    ],
    [
        'page.content.size',
        0,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\SizeMetric',
            'value' => 0,
            'impact' => 10,
            'analysis' => 'Looks that your site content is empty'
        ]
    ],
    [
        'page.content.size',
        false,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\SizeMetric',
            'value' => false,
            'impact' => 10,
            'analysis' => 'Can not read your page content'
        ]
    ],
    [
        'page.content.size',
        30001,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\SizeMetric',
            'value' => 30001,
            'impact' => 1,
            'analysis' => 'You should consider some optimisation'
        ]
    ],
    [
        'page.content.size',
        80001,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\SizeMetric',
            'value' => 80001,
            'impact' => 3,
            'analysis' => 'The site is very big. You should consider rebuilding'
        ]
    ],
    [
        'page.content.ratio',
        ['content_size' => 1980, 'code_size' => 6960],
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\RatioMetric',
            'value' => 28.0,
            'impact' => 0,
            'analysis' => 'Page has good content to code ratio'
        ]
    ],
    [
        'page.content.ratio',
        false,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\RatioMetric',
            'value' => 0,
            'impact' => 8,
            'analysis' => 'Content to code ratio is too low'
        ]
    ],
    [
        'page.content.ratio',
        ['content_size' => 19, 'code_size' => 100],
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\RatioMetric',
            'value' => 19.0,
            'impact' => 5,
            'analysis' => 'Consider adding more text to your page or remove unnecessary html code'
        ]
    ],
    [
        'page.content.ratio',
        ['content_size' => 8, 'code_size' => 100],
        [
            'class' => '\SeoAnalyzer\Metric\Page\Content\RatioMetric',
            'value' => 8.0,
            'impact' => 8,
            'analysis' => 'Content to code ratio is too low'
        ]
    ],
    [
        'page.alts',
        ['description1', 'description2', 'description3'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\AltsMetric',
            'value' => ['description1', 'description2', 'description3'],
            'impact' => 0,
            'analysis' => 'Good! All images on site have alternate descriptions'
        ]
    ],
    [
        'page.alts',
        ['description1', '', ''],
        [
            'class' => '\SeoAnalyzer\Metric\Page\AltsMetric',
            'value' => ['description1', '', ''],
            'impact' => 3,
            'analysis' => 'You should optimise your site adding missing alt descriptions'
        ]
    ],
    [
        'page.alts',
        ['desc1', '', '', 'desc2', '', '', '', '', '', 'desc3', '', '', '', ''],
        [
            'class' => '\SeoAnalyzer\Metric\Page\AltsMetric',
            'value' => ['desc1', '', '', 'desc2', '', '', '', '', '', 'desc3', '', '', '', ''],
            'impact' => 5,
            'analysis' => 'There is a lot of images without alternate texts'
        ]
    ],
    [
        'page.alts',
        false,
        [
            'class' => '\SeoAnalyzer\Metric\Page\AltsMetric',
            'impact' => 0,
            'analysis' => 'There is nothing to do here as there is no images on the site'
        ]
    ],

    [
        'page.loadTime',
        0.34,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LoadTimeMetric',
            'value' => 0.34,
            'impact' => 0,
            'analysis' => 'The site loads very fast'
        ]
    ],
    [
        'page.loadTime',
        1.26,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LoadTimeMetric',
            'value' => 1.26,
            'impact' => 2,
            'analysis' => 'You should optimise your site for faster loading'
        ]
    ],
    [
        'page.loadTime',
        4.11,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LoadTimeMetric',
            'value' => 4.11,
            'impact' => 8,
            'analysis' => 'The site takes very long to load'
        ]
    ],

    [
        'page.url.length',
        16,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Url\LengthMetric',
            'value' => 16,
            'impact' => 0,
            'analysis' => 'The size of URL is ok'
        ]
    ],
    [
        'page.url.length',
        30,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Url\LengthMetric',
            'value' => 30,
            'impact' => 1,
            'analysis' => 'You should consider using some shorter URL'
        ]
    ],
    [
        'page.url.length',
        44,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Url\LengthMetric',
            'value' => 44,
            'impact' => 4,
            'analysis' => 'The site URL is very long'
        ]
    ],
    [
        'page.redirect',
        false,
        [
            'class' => '\SeoAnalyzer\Metric\Page\RedirectMetric',
            'impact' => 0,
            'analysis' => 'no'
        ]
    ],
    [
        'page.redirect',
        true,
        [
            'class' => '\SeoAnalyzer\Metric\Page\RedirectMetric',
            'impact' => 2,
            'analysis' => 'You should avoid redirects'
        ]
    ],
    [
        'page.ssl',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\SSLMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.redirect',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\RedirectMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.url.length',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\Url\LengthMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.loadTime',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LoadTimeMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],

    [
        'page.canonical',
        ['canonical' => '', 'documentUrl' => 'https://example.com/page'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\CanonicalMetric',
            'value' => ['canonical' => '', 'documentUrl' => 'https://example.com/page'],
            'impact' => 2,
            'analysis' => 'Missing canonical link'
        ]
    ],
    [
        'page.canonical',
        ['canonical' => 'https://example.com/page', 'documentUrl' => 'https://example.com/page'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\CanonicalMetric',
            'value' => ['canonical' => 'https://example.com/page', 'documentUrl' => 'https://example.com/page'],
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.canonical',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\CanonicalMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.canonicalorigin',
        ['canonical' => 'https://other.com/page', 'documentUrl' => 'https://example.com/page'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\CanonicalOriginMetric',
            'value' => ['canonical' => 'https://other.com/page', 'documentUrl' => 'https://example.com/page'],
            'impact' => 5,
            'analysis' => 'Canonical points to another origin'
        ]
    ],
    [
        'page.canonicalorigin',
        ['canonical' => 'https://example.com/page', 'documentUrl' => 'https://example.com/page'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\CanonicalOriginMetric',
            'value' => ['canonical' => 'https://example.com/page', 'documentUrl' => 'https://example.com/page'],
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.canonicalorigin',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\CanonicalOriginMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.robots',
        ['noindex'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\RobotsMetric',
            'value' => ['noindex'],
            'impact' => 8,
            'analysis' => 'Page is blocked from indexing (noindex)'
        ]
    ],
    [
        'page.robots',
        [],
        [
            'class' => '\SeoAnalyzer\Metric\Page\RobotsMetric',
            'value' => [],
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.robots',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\RobotsMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.language',
        '',
        [
            'class' => '\SeoAnalyzer\Metric\Page\LanguageMetric',
            'value' => '',
            'impact' => 3,
            'analysis' => 'Missing html lang attribute'
        ]
    ],
    [
        'page.language',
        'not-a-valid-lang',
        [
            'class' => '\SeoAnalyzer\Metric\Page\LanguageMetric',
            'value' => 'not-a-valid-lang',
            'impact' => 2,
            'analysis' => 'Malformed html lang attribute'
        ]
    ],
    [
        'page.language',
        'pl-PL',
        [
            'class' => '\SeoAnalyzer\Metric\Page\LanguageMetric',
            'value' => 'pl-PL',
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.language',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LanguageMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.links.internal',
        ['links' => [], 'documentUrl' => 'https://example.com/page'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\LinksInternalMetric',
            'value' => ['links' => [], 'documentUrl' => 'https://example.com/page'],
            'impact' => 3,
            'analysis' => 'No internal links'
        ]
    ],
    [
        'page.links.internal',
        ['links' => ['/about', 'https://example.com/contact'], 'documentUrl' => 'https://example.com/page'],
        [
            'class' => '\SeoAnalyzer\Metric\Page\LinksInternalMetric',
            'value' => ['links' => ['/about', 'https://example.com/contact'], 'documentUrl' => 'https://example.com/page'],
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.links.internal',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LinksInternalMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.links.text',
        [['href' => '/page', 'text' => ''], ['href' => '#', 'text' => 'click']],
        [
            'class' => '\SeoAnalyzer\Metric\Page\LinksTextMetric',
            'value' => [['href' => '/page', 'text' => ''], ['href' => '#', 'text' => 'click']],
            'impact' => 2,
            'analysis' => 'Link without anchor text; Placeholder href'
        ]
    ],
    [
        'page.links.text',
        [['href' => '/page', 'text' => 'click here']],
        [
            'class' => '\SeoAnalyzer\Metric\Page\LinksTextMetric',
            'value' => [['href' => '/page', 'text' => 'click here']],
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.links.text',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\LinksTextMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ],
    [
        'page.x_robots_tag',
        ['X-Robots-Tag' => ['noindex']],
        [
            'class' => '\SeoAnalyzer\Metric\Page\XRobotsTagMetric',
            'value' => ['X-Robots-Tag' => ['noindex']],
            'impact' => 8,
            'analysis' => 'X-Robots-Tag directives found: noindex'
        ]
    ],
    [
        'page.x_robots_tag',
        ['Content-Type' => ['text/html']],
        [
            'class' => '\SeoAnalyzer\Metric\Page\XRobotsTagMetric',
            'value' => ['Content-Type' => ['text/html']],
            'impact' => 0,
            'analysis' => 'yes'
        ]
    ],
    [
        'page.x_robots_tag',
        AbstractMetric::NOT_APPLICABLE,
        [
            'class' => '\SeoAnalyzer\Metric\Page\XRobotsTagMetric',
            'value' => AbstractMetric::NOT_APPLICABLE,
            'impact' => 0,
            'analysis' => 'Not applicable in HTML mode'
        ]
    ]
];
