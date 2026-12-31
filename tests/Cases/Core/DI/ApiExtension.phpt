<?php declare(strict_types = 1);

use Apitte\Core\Application\Application;
use Apitte\Core\DI\ApiExtension;
use Apitte\Core\DI\Config\ApiConfig;
use Apitte\Core\DI\Plugin\CoreSchemaPlugin;
use Apitte\Core\DI\Plugin\CoreServicesPlugin;
use Apitte\Core\Dispatcher\JsonDispatcher;
use Apitte\Core\ErrorHandler\IErrorHandler;
use Apitte\Core\ErrorHandler\PsrLogErrorHandler;
use Apitte\Core\Mapping\Parameter\StringTypeMapper;
use Apitte\Core\Mapping\RequestParameterMapping;
use Apitte\Core\Mapping\Validator\IEntityValidator;
use Apitte\Core\Mapping\Validator\SymfonyValidator;
use Apitte\Core\Schema\Schema;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\Neonkit;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Tester\Assert;
use Tests\Fixtures\Controllers\AtSignController;
use Tests\Fixtures\Controllers\AttributeFoobarController;
use Tests\Fixtures\Psr\DummyLogger;

require_once __DIR__ . '/../../../bootstrap.php';

// Default
Toolkit::test(function (): void {
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig([
			'parameters' => [
				'debugMode' => true,
			],
		]);
	}, 1);

	/** @var Container $container */
	$container = new $class();

	Assert::type(JsonDispatcher::class, $container->getService('api.core.dispatcher'));
	Assert::type(Schema::class, $container->getService('api.core.schema'));
	Assert::type(Application::class, $container->getService('api.core.application'));
});

// Attributes
Toolkit::test(function (): void {
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig([
			'parameters' => [
				'debugMode' => true,
			],
			'services' => [
				AttributeFoobarController::class,
			],
		]);
	}, 2);

	/** @var Container $container */
	$container = new $class();

	/** @var Schema $schema */
	$schema = $container->getService('api.core.schema');
	Assert::count(4, $schema->getEndpoints());
	Assert::equal(['GET'], $schema->getEndpoints()[0]->getMethods());
	Assert::equal('/api/v1/foobar/baz1', $schema->getEndpoints()[0]->getMask());
	Assert::equal('#^/api/v1/foobar/baz1$#', $schema->getEndpoints()[0]->getPattern());
	Assert::equal([], $schema->getEndpoints()[0]->getParameters());
	Assert::equal(AttributeFoobarController::class, $schema->getEndpoints()[0]->getHandler()->getClass());
	Assert::equal('baz1', $schema->getEndpoints()[0]->getHandler()->getMethod());
});

// PsrErrorHandler
Toolkit::test(function (): void {
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig([
			'parameters' => [
				'debugMode' => true,
			],
			'services' => [
				DummyLogger::class,
			],
		]);
	}, 3);

	/** @var Container $container */
	$container = new $class();

	/** @var IErrorHandler $errorHandler */
	$errorHandler = $container->getService('api.core.errorHandler');
	Assert::true($errorHandler instanceof PsrLogErrorHandler);
});

// Mapping > SymfonyValidator
Toolkit::test(function (): void {
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig(Neonkit::load(<<<'NEON'
			services:
				validator:
					factory: Apitte\Core\Mapping\Validator\SymfonyValidator()
					setup:
						- setConstraintValidatorFactory(Symfony\Component\Validator\ConstraintValidatorFactory())
						- setTranslator(Symfony\Component\Translation\Translator(en))
						- setTranslationDomain(validators)
			api:
				plugins:
					Apitte\Core\DI\Plugin\CoreMappingPlugin:
						request:
							validator: @validator
		NEON
		));
	}, 4);

	/** @var Container $container */
	$container = new $class();

	/** @var IEntityValidator $validator */
	$validator = $container->getService('api.mapping.request.entity.mapping.validator');
	Assert::type(SymfonyValidator::class, $validator);
});

// Mapping - custom type
Toolkit::test(function (): void {
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig(Neonkit::load(<<<'NEON'
			api:
				plugins:
					Apitte\Core\DI\Plugin\CoreMappingPlugin:
						types:
							bar: Apitte\Core\Mapping\Parameter\StringTypeMapper
		NEON
		));
	}, 5);

	/** @var Container $container */
	$container = new $class();

	/** @var RequestParameterMapping $mapping*/
	$mapping = $container->getService('api.mapping.request.parameters.mapping');
	Assert::type(StringTypeMapper::class, $mapping->getMapper('bar'));
});

// Texts starting with @ in schema are not references to services
Toolkit::test(function (): void {
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig([
			'parameters' => [
				'debugMode' => true,
			],
			'services' => [
				AtSignController::class,
			],
		]);
	}, 6);

	/** @var Container $container */
	$container = new $class();

	/** @var Schema $schema */
	$schema = $container->getService('api.core.schema');
	$endpoint = $schema->getEndpoints()[0];

	Assert::same('@internal', $endpoint->getTag('single'));
	Assert::same('@@all', $endpoint->getTag('double'));
	Assert::same('@', $endpoint->getTag('sign'));
	Assert::same('@stdClass::Foo', $endpoint->getResponses()['200']->getDescription());
	Assert::same('@id', $endpoint->getParameters()['id']->getDescription());
	Assert::same(['@asc', 'desc@', '@@random'], $endpoint->getParameters()['sort']->getEnum());
	Assert::same(['description' => '@foo', 'x-owner' => ['name' => '@team', 'mail' => 'api@example.com']], $endpoint->getOpenApi()['method']);
});

// Texts starting with @ in schema loaded from NEON files are not references to services
Toolkit::test(function (): void {
	$file = Environment::getTestDir() . '/schema.neon';
	file_put_contents($file, <<<'NEON'
		Tests\Fixtures\Controllers\AtSignController:
			path: /at-sign
			methods:
				index:
					path: '/{id}'
					methods: [GET]
					tags:
						single: '@internal'
						unquoted: @internal
						sign: '@'
						number: 2
					parameters:
						id:
							description: '@id'
						sort:
							in: query
							enum: ['@asc', desc@, 3]
					openapi:
						'@key': '@foo'
						x-owner:
							name: '@team'
							mail: api@example.com
		NEON);

	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(function (Compiler $compiler) use ($file): void {
		$compiler->addExtension('api', new ApiExtension());
		$compiler->addConfig([
			'parameters' => [
				'debugMode' => true,
			],
			'services' => [
				AtSignController::class,
			],
			'api' => [
				'plugins' => [
					CoreSchemaPlugin::class => [
						'loaders' => [
							'annotations' => ['enable' => false],
							'neon' => ['enable' => true, 'files' => [$file]],
						],
					],
				],
			],
		]);
	}, 7);

	/** @var Container $container */
	$container = new $class();

	/** @var Schema $schema */
	$schema = $container->getService('api.core.schema');
	$endpoint = $schema->getEndpoints()[0];

	Assert::same('@internal', $endpoint->getTag('single'));
	Assert::same('@internal', $endpoint->getTag('unquoted'));
	Assert::same('@', $endpoint->getTag('sign'));
	Assert::same(2, $endpoint->getTag('number'));
	Assert::same('@id', $endpoint->getParameters()['id']->getDescription());
	Assert::same(['@asc', 'desc@', 3], $endpoint->getParameters()['sort']->getEnum());
	Assert::same(['@key' => '@foo', 'x-owner' => ['name' => '@team', 'mail' => 'api@example.com']], $endpoint->getOpenApi()['method']);
});

// Config is typed
Toolkit::test(function (): void {
	$extension = new ApiExtension();
	$compiler = new Compiler();
	$compiler->addExtension('api', $extension);
	$compiler->addConfig([
		'parameters' => ['debugMode' => true],
		'api' => ['catchException' => false],
	]);
	$compiler->compile();

	$config = $extension->getConfig();

	Assert::type(ApiConfig::class, $config);
	Assert::false($config->catchException);
	Assert::true($config->debug);
	Assert::same([CoreServicesPlugin::class => [], CoreSchemaPlugin::class => []], $config->plugins);
});
