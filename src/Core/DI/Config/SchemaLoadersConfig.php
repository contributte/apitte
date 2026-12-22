<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

final class SchemaLoadersConfig
{

	public function __construct(
		public readonly AnnotationsLoaderConfig $annotations = new AnnotationsLoaderConfig(),
		public readonly NeonLoaderConfig $neon = new NeonLoaderConfig(),
	)
	{
	}

}
