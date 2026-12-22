<?php declare(strict_types = 1);

namespace Apitte\OpenApi\DI;

use Nette\DI\Definitions\Statement;

final class OpenApiConfig
{

	/**
	 * @param array<string|Statement> $definitions
	 * @param mixed[] $definition
	 * @param list<string> $files
	 */
	public function __construct(
		public readonly array $definitions = [],
		public readonly array $definition = [],
		public readonly array $files = [],
		public readonly SwaggerUiConfig $swaggerUi = new SwaggerUiConfig(),
	)
	{
	}

}
