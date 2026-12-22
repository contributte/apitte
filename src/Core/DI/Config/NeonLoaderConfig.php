<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

final class NeonLoaderConfig
{

	/**
	 * @param list<string> $files
	 */
	public function __construct(
		public readonly bool $enable = false,
		public readonly array $files = [],
	)
	{
	}

}
