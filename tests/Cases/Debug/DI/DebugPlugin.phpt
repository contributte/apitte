<?php declare(strict_types = 1);

use Apitte\Core\DI\ApiExtension;
use Apitte\Core\DI\Plugin\CoreDecoratorPlugin;
use Apitte\Core\DI\Plugin\CoreSchemaPlugin;
use Apitte\Core\DI\Plugin\CoreServicesPlugin;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointNegotiation;
use Apitte\Core\Schema\Schema;
use Apitte\Debug\DI\DebugPlugin;
use Apitte\Debug\Schema\Serialization\DebugSchemaDecorator;
use Apitte\Negotiation\DI\NegotiationPlugin;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Tester\Assert;
use Tests\Fixtures\Controllers\AttributeFoobarController;

require_once __DIR__ . '/../../../bootstrap.php';

final class CustomSchemaPlugin extends CoreSchemaPlugin
{

}

/**
 * @return list<string>
 */
function compileSuffixes(bool $debug, string $key, string $schemaPlugin = CoreSchemaPlugin::class): array
{
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler) use ($debug, $schemaPlugin): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig([
			'api' => [
				'debug' => $debug,
				'plugins' => [
					CoreServicesPlugin::class => [],
					$schemaPlugin => [],
					CoreDecoratorPlugin::class => [],
					NegotiationPlugin::class => [],
					DebugPlugin::class => [],
				],
			],
			'services' => [
				AttributeFoobarController::class,
			],
		]);
	}, $key);

	/** @var Container $container */
	$container = new $class();
	$schema = $container->getByType(Schema::class);

	$suffixes = [];

	foreach ($schema->getEndpoints() as $endpoint) {
		assert($endpoint instanceof Endpoint);
		$suffixes = array_merge($suffixes, array_map(static fn (EndpointNegotiation $negotiation): string => $negotiation->getSuffix(), $endpoint->getNegotiations()));
	}

	return array_values(array_unique($suffixes));
}

// Debug suffixes are added in debug mode only, also when containers are compiled in the same process
Toolkit::test(function (): void {
	Assert::contains('.debug', compileSuffixes(true, 'debug-plugin-debug'));
	Assert::notContains('.debug', compileSuffixes(false, 'debug-plugin-production'));
	Assert::notContains('.debugdata', compileSuffixes(false, 'debug-plugin-production'));
});

// Debug suffixes are added also with a custom schema plugin
Toolkit::test(function (): void {
	Assert::contains('.debug', compileSuffixes(true, 'debug-plugin-custom-schema', CustomSchemaPlugin::class));
});

// Decorators registered for all containers are still applied
Toolkit::test(function (): void {
	CoreSchemaPlugin::$decorators['custom'] = new DebugSchemaDecorator();

	try {
		Assert::contains('.debug', compileSuffixes(false, 'debug-plugin-static-decorator'));
	} finally {
		unset(CoreSchemaPlugin::$decorators['custom']);
	}
});
