<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition;

use Override;
use Symfony\Component\Yaml\Yaml;

class YamlDefinition implements IDefinition
{

	public function __construct(
		private readonly string $file,
	)
	{
	}

	/**
	 * @return mixed[]
	 */
	#[Override]
	public function load(): array
	{
		$decode = Yaml::parseFile($this->file);

		if ($decode === false || $decode === null) {
			return [];
		}

		return $decode;
	}

}
