<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric\Mock;

use Psr\SimpleCache\InvalidArgumentException;

final class TestCacheInvalidKeyException extends \InvalidArgumentException implements InvalidArgumentException
{
}
