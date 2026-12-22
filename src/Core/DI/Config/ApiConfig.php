<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

use Apitte\Core\DI\Plugin\CoreSchemaPlugin;
use Apitte\Core\DI\Plugin\CoreServicesPlugin;

final class ApiConfig
{

	/**
	 * @param array<class-string, mixed[]> $plugins
	 */
	public function __construct(
		public readonly bool $catchException = true,
		public readonly bool $debug = false,
		public readonly array $plugins = [
			CoreServicesPlugin::class => [],
			CoreSchemaPlugin::class => [],
		],
	)
	{
	}

}
