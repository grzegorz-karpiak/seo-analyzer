<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Factor;
use SeoAnalyzer\Metric\AbstractMetric;

class MetaMetric extends AbstractMetric
{
    public string $description = 'Html meta tags information';

    protected array $results = [
        'no_tags' => [
            self::IMPACT => 8,
            self::MESSAGE => 'Missing page title and description meta tags. You should add the title meta tag at least'
        ],
        'title_length' => [
            self::IMPACT => 5,
            self::MESSAGE => 'The page title length should be between 10 and 60 characters.' .
                ' Title should also include your main keyword'
        ],
        'missing_description' => [
            self::IMPACT => 5,
            self::MESSAGE => 'Missing page meta description tag. We strongly recommend to add it.' .
                ' It should be between 30 and 120 characters and should include your main keyword'
        ],
        'description_length' => [
            self::IMPACT => 3,
            self::MESSAGE => 'The page meta description length should be between 30 and 120 characters.' .
                ' Description should also include your main keyword'
        ]
    ];

    public function __construct(mixed $inputData)
    {
        parent::__construct($inputData);
        $this->setUpResultsConditions();
    }

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        return $this->checkTheResults('The site meta tags look good');
    }

    /**
     * @inheritDoc
     * @param array<string, mixed> $conditions
     */
    protected function setUpResultsConditions(array $conditions = []): bool
    {
        $value = is_array($this->value) ? $this->value : [];
        $conditions = ['no_tags' => $value === []];
        if ($value === []) {
            return parent::setUpResultsConditions($conditions);
        }
        $title = $value[Factor::TITLE] ?? null;
        $title = is_string($title) ? $title : '';
        $meta = $value[Factor::META] ?? null;
        $description = is_array($meta) ? ($meta[self::DESCRIPTION] ?? null) : null;
        $conditions = array_merge($conditions, [
            'title_length' => mb_strlen($title) < 10 || mb_strlen($title) > 60,
            'missing_description' => isset($value[Factor::META]) && ($description === null || $description === ''),
            'description_length' => is_string($description) && (mb_strlen($description) < 30 || mb_strlen($description) > 120),
        ]);
        return parent::setUpResultsConditions($conditions);
    }
}
