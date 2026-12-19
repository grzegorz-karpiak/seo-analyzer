<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

// Isolated cache directory per test process so parallel runs (e.g. multiple checkouts) do not collide.
putenv('SEO_ANALYZER_CACHE_DIR=' . sys_get_temp_dir() . '/seo-analyzer-tests-' . getmypid());
