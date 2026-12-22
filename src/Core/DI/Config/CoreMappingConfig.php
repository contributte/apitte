<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

final class CoreMappingConfig
{

	/**
	 * @param array<string, string> $types
	 */
	public function __construct(
		public readonly array $types = [],
		public readonly RequestMappingConfig $request = new RequestMappingConfig(),
	)
	{
	}

}
