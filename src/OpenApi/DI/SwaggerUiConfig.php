<?php declare(strict_types = 1);

namespace Apitte\OpenApi\DI;

use Contributte\OpenApi\Tracy\SwaggerPanel;

final class SwaggerUiConfig
{

	public function __construct(
		public readonly ?string $url = null,
		public readonly string $expansion = SwaggerPanel::EXPANSION_LIST,
		public readonly bool|string $filter = true,
		public readonly string $title = 'OpenAPI',
		public readonly bool $panel = false,
	)
	{
	}

}
