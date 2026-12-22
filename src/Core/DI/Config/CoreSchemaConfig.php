<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

use Apitte\Core\Schema\Validation\ControllerPathValidation;
use Apitte\Core\Schema\Validation\ControllerValidation;
use Apitte\Core\Schema\Validation\FullpathValidation;
use Apitte\Core\Schema\Validation\GroupPathValidation;
use Apitte\Core\Schema\Validation\IdValidation;
use Apitte\Core\Schema\Validation\NegotiationValidation;
use Apitte\Core\Schema\Validation\PathValidation;
use Apitte\Core\Schema\Validation\RequestBodyValidation;

final class CoreSchemaConfig
{

	/**
	 * @param mixed[] $schema
	 * @param mixed[] $validations
	 */
	public function __construct(
		public readonly SchemaLoadersConfig $loaders = new SchemaLoadersConfig(),
		public readonly array $schema = [],
		public readonly array $validations = [
			'controller' => ControllerValidation::class,
			'controllerPath' => ControllerPathValidation::class,
			'fullPath' => FullpathValidation::class,
			'groupPath' => GroupPathValidation::class,
			'id' => IdValidation::class,
			'negotiation' => NegotiationValidation::class,
			'path' => PathValidation::class,
			'requestBody' => RequestBodyValidation::class,
		],
	)
	{
	}

}
