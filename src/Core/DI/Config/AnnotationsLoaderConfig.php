<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

use Apitte\Core\DI\Loader\AttributeLoader;

final class AnnotationsLoaderConfig
{

	public function __construct(
		public readonly bool $enable = true,
		public readonly string $loader = AttributeLoader::class,
	)
	{
	}

}
