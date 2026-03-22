<?php

declare(strict_types=1);

namespace Zeryon\Core\Container;

use Psr\Container\ContainerExceptionInterface;

/**
 * Container exception
 */
class ContainerException extends \Exception implements ContainerExceptionInterface
{
}
