<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\DI\Loader\NeonLoader;
use Apitte\Core\Schema\EndpointParameter;
use Apitte\Core\Schema\SchemaBuilder;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Controllers\ApiV1Controller;
use Tests\Fixtures\Negotiation\FooRenderer;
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

// All settings of controller and method
Toolkit::test(function (): void {
	$loader = new NeonLoader([
		ApiV1Controller::class => [
			'id' => 'users',
			'path' => '/users',
			'groupIds' => ['api'],
			'groupPaths' => ['/api/v1'],
			'tags' => ['group' => 'users'],
			'openapi' => ['tags' => [['name' => 'Users']]],
			'methods' => [
				'update' => [
					'id' => 'update',
					'path' => '/{id}',
					'methods' => ['PUT', 'PATCH'],
					'tags' => ['role' => 'admin'],
					'openapi' => ['summary' => 'Updates user'],
					'parameters' => [
						'id' => ['type' => EndpointParameter::TYPE_INTEGER, 'description' => 'User ID'],
						'notify' => [
							'type' => EndpointParameter::TYPE_STRING,
							'in' => EndpointParameter::IN_QUERY,
							'required' => false,
							'allowEmpty' => true,
							'deprecated' => true,
							'enum' => ['email', 'sms'],
						],
					],
					'negotiations' => [
						'.json' => ['default' => true],
						'.html' => ['renderer' => FooRenderer::class],
					],
					'requestBody' => [
						'required' => true,
						'description' => 'User',
						'entity' => SimpleResponseEntity::class,
						'validation' => false,
					],
				],
			],
		],
	]);

	$controller = $loader->load(new SchemaBuilder())->getControllers()[ApiV1Controller::class];

	Assert::same('users', $controller->getId());
	Assert::same('/users', $controller->getPath());
	Assert::same(['api'], $controller->getGroupIds());
	Assert::same(['/api/v1'], $controller->getGroupPaths());
	Assert::same(['group' => 'users'], $controller->getTags());
	Assert::same(['tags' => [['name' => 'Users']]], $controller->getOpenApi());

	$method = $controller->getMethods()['update'];

	Assert::same('update', $method->getId());
	Assert::same('/{id}', $method->getPath());
	Assert::same(['PUT', 'PATCH'], $method->getHttpMethods());
	Assert::same(['role' => 'admin'], $method->getTags());
	Assert::same(['summary' => 'Updates user'], $method->getOpenApi());

	$id = $method->getParameters()['id'];

	Assert::same(EndpointParameter::TYPE_INTEGER, $id->getType());
	Assert::same(EndpointParameter::IN_PATH, $id->getIn());
	Assert::same('User ID', $id->getDescription());
	Assert::true($id->isRequired());
	Assert::false($id->isAllowEmpty());
	Assert::false($id->isDeprecated());
	Assert::null($id->getEnum());

	$notify = $method->getParameters()['notify'];

	Assert::same(EndpointParameter::IN_QUERY, $notify->getIn());
	Assert::false($notify->isRequired());
	Assert::true($notify->isAllowEmpty());
	Assert::true($notify->isDeprecated());
	Assert::same(['email', 'sms'], $notify->getEnum());

	[$json, $html] = array_values($method->getNegotiations());

	Assert::same('.json', $json->getSuffix());
	Assert::true($json->isDefault());
	Assert::null($json->getRenderer());
	Assert::same('.html', $html->getSuffix());
	Assert::false($html->isDefault());
	Assert::same(FooRenderer::class, $html->getRenderer());

	$requestBody = $method->getRequestBody();

	Assert::true($requestBody?->isRequired());
	Assert::same('User', $requestBody?->getDescription());
	Assert::same(SimpleResponseEntity::class, $requestBody?->getEntity());
	Assert::false($requestBody?->isValidation());
});

// Default settings
Toolkit::test(function (): void {
	$loader = new NeonLoader([ApiV1Controller::class => ['methods' => ['list' => []]]]);
	$controller = $loader->load(new SchemaBuilder())->getControllers()[ApiV1Controller::class];
	$method = $controller->getMethods()['list'];

	Assert::null($controller->getId());
	Assert::same('', $controller->getPath());
	Assert::same('', $method->getPath());
	Assert::same([], $method->getHttpMethods());
	Assert::same([], $method->getParameters());
	Assert::same([], $method->getNegotiations());
	Assert::same([], $method->getResponses());
	Assert::null($method->getRequestBody());
});
