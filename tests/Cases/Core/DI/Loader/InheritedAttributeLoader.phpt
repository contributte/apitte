<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\DI\Loader\AttributeLoader;
use Apitte\Core\Schema\SchemaBuilder;
use Contributte\Tester\Toolkit;
use Nette\DI\ContainerBuilder;
use Tester\Assert;
use Tests\Fixtures\Controllers\Inheritance\ChildController;
use Tests\Fixtures\Controllers\Inheritance\ParentController;

// Paths, ids and tags of parents do not depend on the order of controllers when one of them extends another
Toolkit::test(function (): void {
	$parent = [['/api', '/v1'], ['testapi'], '/parent', ['Parent' => null]];
	$child = [['/api', '/v1', '/parent'], ['testapi'], '/child', ['Child' => null, 'Parent' => null]];
	$orders = [
		[ParentController::class => $parent],
		[ChildController::class => $child],
		[ParentController::class => $parent, ChildController::class => $child],
		[ChildController::class => $child, ParentController::class => $parent],
	];

	foreach ($orders as $expected) {
		$builder = new ContainerBuilder();

		foreach (array_keys($expected) as $type) {
			$builder->addDefinition(null)->setType($type);
		}

		$actual = [];

		foreach ((new AttributeLoader($builder))->load(new SchemaBuilder())->getControllers() as $controller) {
			Assert::same(['index'], array_keys($controller->getMethods()));
			$actual[$controller->getClass()] = [
				$controller->getGroupPaths(),
				$controller->getGroupIds(),
				$controller->getPath(),
				$controller->getTags(),
			];
		}

		Assert::same($expected, $actual);
	}
});
