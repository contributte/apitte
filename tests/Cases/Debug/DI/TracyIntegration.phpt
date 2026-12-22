<?php declare(strict_types = 1);

use Apitte\Core\DI\ApiExtension;
use Apitte\Core\DI\Plugin\CoreSchemaPlugin;
use Apitte\Core\DI\Plugin\CoreServicesPlugin;
use Apitte\Debug\DI\DebugPlugin;
use Apitte\Debug\Tracy\Panel\ApiPanel;
use Apitte\OpenApi\DI\OpenApiPlugin;
use Contributte\OpenApi\Tracy\SwaggerPanel;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Tester\Assert;
use Tracy\Bar;
use Tracy\Bridges\Nette\TracyExtension;

require_once __DIR__ . '/../../../bootstrap.php';

function createContainer(bool $tracy, string $key): Container
{
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler) use ($tracy): void {
		$compiler->addExtension('api', new ApiExtension());

		// Registered after api extension on purpose, services are looked up by type
		if ($tracy) {
			$compiler->addExtension('debugger', new TracyExtension(true, true));
		}

		$compiler->addConfig([
			'api' => [
				'debug' => true,
				'plugins' => [
					CoreServicesPlugin::class => [],
					CoreSchemaPlugin::class => [],
					DebugPlugin::class => ['debug' => ['panel' => true]],
					OpenApiPlugin::class => ['swaggerUi' => ['panel' => true]],
				],
			],
		]);
	}, $key);

	return new $class();
}

// Panels are added to Tracy bar found by type
Toolkit::test(function (): void {
	$container = createContainer(true, 'tracy-integration');
	$container->initialize();

	$bar = $container->getByType(Bar::class);

	Assert::type(ApiPanel::class, $bar->getPanel(ApiPanel::class));
	Assert::type(SwaggerPanel::class, $bar->getPanel(SwaggerPanel::class));
});

// Container without Tracy extension can be initialized
Toolkit::test(function (): void {
	$container = createContainer(false, 'tracy-integration-without-tracy');

	Assert::noError(static fn () => $container->initialize());
});
