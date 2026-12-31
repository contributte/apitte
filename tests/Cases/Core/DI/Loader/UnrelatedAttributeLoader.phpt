<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\DI\Loader\AttributeLoader;
use Apitte\Core\Schema\SchemaBuilder;
use Contributte\Tester\Toolkit;
use Nette\DI\ContainerBuilder;
use Tester\Assert;
use Tests\Fixtures\Controllers\Invalid\MissingApitteAttributeClassController;
use Tests\Fixtures\Controllers\Invalid\MissingApitteAttributeController;
use Tests\Fixtures\Controllers\Invalid\MissingUseClassController;
use Tests\Fixtures\Controllers\Invalid\MissingUseController;
use Tests\Fixtures\Controllers\UnrelatedAttributesController;

// Unrelated and missing attributes are ignored, attributes extending those of Apitte are processed
Toolkit::test(function (): void {
	$builder = new ContainerBuilder();
	$builder->addDefinition(null)->setType(UnrelatedAttributesController::class);

	$controllers = (new AttributeLoader($builder))->load(new SchemaBuilder())->getControllers();

	Assert::count(1, $controllers);

	$controller = reset($controllers);
	Assert::same('/unrelated', $controller->getPath());
	Assert::same(['access' => 'internal'], $controller->getTags());
	Assert::same(['index'], array_keys($controller->getMethods()));

	$method = $controller->getMethods()['index'];
	Assert::same('/', $method->getPath());
	Assert::same(['GET'], $method->getHttpMethods());
	Assert::same(['access' => 'internal'], $method->getTags());
});

// Missing attributes probably meant for Apitte are reported
Toolkit::test(function (): void {
	$classes = [
		MissingUseController::class => 'Tests\Fixtures\Controllers\Invalid\Path',
		MissingUseClassController::class => 'Tests\Fixtures\Controllers\Invalid\Path',
		MissingApitteAttributeController::class => 'Apitte\Core\Annotation\Controller\Missing',
		MissingApitteAttributeClassController::class => 'Apitte\Core\Annotation\Controller\Missing',
	];

	foreach ($classes as $class => $attribute) {
		$builder = new ContainerBuilder();
		$builder->addDefinition(null)->setType($class);

		Assert::exception(
			static fn () => (new AttributeLoader($builder))->load(new SchemaBuilder()),
			Error::class,
			sprintf('Attribute class "%s" not found', $attribute)
		);
	}
});
