<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\DI\Loader\NeonLoader;
use Apitte\Core\Schema\SchemaBuilder;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Controllers\ApiV1Controller;
use Tests\Fixtures\ResponseEntity\SimpleResponseEntity;

// Responses with entity
Toolkit::test(function (): void {
	$loader = new NeonLoader([
		ApiV1Controller::class => [
			'path' => '/api',
			'methods' => [
				'list' => [
					'path' => '/list',
					'methods' => ['GET'],
					'responses' => [
						['code' => 200, 'description' => 'List', 'entity' => SimpleResponseEntity::class],
						['code' => '404', 'description' => 'Not found'],
						['code' => 500],
					],
				],
			],
		],
	]);

	$builder = $loader->load(new SchemaBuilder());
	$responses = $builder->getControllers()[ApiV1Controller::class]->getMethods()['list']->getResponses();

	Assert::same(['200', '404', '500'], array_map(static fn ($response): string => $response->getCode(), array_values($responses)));
	Assert::same(SimpleResponseEntity::class, $responses['200']->getEntity());
	Assert::same('List', $responses['200']->getDescription());
	Assert::null($responses['404']->getEntity());
	Assert::same('', $responses['500']->getDescription());
});
