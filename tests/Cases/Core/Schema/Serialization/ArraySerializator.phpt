<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointParameter;
use Apitte\Core\Schema\EndpointRequestBody;
use Apitte\Core\Schema\SchemaBuilder;
use Apitte\Core\Schema\Serialization\ArraySerializer;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// Serialize: success
Toolkit::test(function (): void {
	$serializer = new ArraySerializer();

	$builder = new SchemaBuilder();

	$c1 = $builder->addController('c1-class');
	$c1->setId('c1-id');
	$c1->setPath('c1-path');
	$c1->addGroupId('c1-group-id');
	$c1->addGroupPath('group1-path');
	$c1->addGroupPath('group2-path');
	$c1->addTag('c1-t1', 'c1-t1-value');

	$c1->addMethod('m1'); // Skipped, missing path

	$m2 = $c1->addMethod('m2');
	$m2->addHttpMethod(Endpoint::METHOD_GET);
	$m2->addHttpMethod(Endpoint::METHOD_POST);
	$m2->addHttpMethod(Endpoint::METHOD_PUT);
	$m2->setPath('m2-path');

	$m3 = $c1->addMethod('m3');
	$m3->setId('m3-id');
	$m3->addHttpMethod(Endpoint::METHOD_GET);
	$m3->addHttpMethod(Endpoint::METHOD_POST);
	$m3->setPath('m3-path/{m3-p1}');
	$m3->addTag('m3-t1');
	$m3->addTag('m3-t2', 'm3-t2-value');

	$m3rb = new EndpointRequestBody();
	$m3rb->setRequired(true);
	$m3rb->setEntity('A\Class\Which\Implements\Apitte\Core\Mapping\Request\IRequestEntity');
	$m3rb->setValidation(false);
	$m3rb->setDescription('description');
	$m3->setRequestBody($m3rb);

	$m3->addResponse('200', 'Success')
		->setEntity('SomeClass[]');
	$m3->addResponse('404', 'Not found');

	$m3->setOpenApi(['openapi' => '3.0.2']);

	$m3n1 = $m3->addNegotiation('json');
	$m3n1->setDefault(true);
	$m3n1->setRenderer('A\\Middleware\\Implementing\\Class');

	$m3n2 = $m3->addNegotiation('xml');
	$m3n2->setDefault(true);

	$m3p1 = $m3->addParameter('m3-p1', EndpointParameter::TYPE_INTEGER);
	$m3p1->setDescription('m3-p1-desc');
	$m3p1->setIn(EndpointParameter::IN_PATH);
	$m3p1->setRequired(true);
	$m3p1->setAllowEmpty(true);
	$m3p1->setDeprecated(true);

	$m3p2 = $m3->addParameter('m3-p2', EndpointParameter::TYPE_STRING);
	$m3p2->setIn(EndpointParameter::IN_QUERY);

	$expected = [
		[
			'handler' => ['class' => 'c1-class', 'method' => 'm2'],
			'id' => null,
			'tags' => ['c1-t1' => 'c1-t1-value'],
			'methods' => ['GET', 'POST', 'PUT'],
			'mask' => '/group1-path/group2-path/c1-path/m2-path',
			'parameters' => [],
			'responses' => [],
			'negotiations' => [],
			'attributes' => ['pattern' => '/group1-path/group2-path/c1-path/m2-path'],
			'openApi' => ['controller' => [], 'method' => []],
		],
		[
			'handler' => [
				'class' => 'c1-class',
				'method' => 'm3',
			],
			'id' => 'c1-group-id.c1-id.m3-id',
			'tags' => ['c1-t1' => 'c1-t1-value', 'm3-t1' => null, 'm3-t2' => 'm3-t2-value'],
			'methods' => ['GET', 'POST'],
			'mask' => '/group1-path/group2-path/c1-path/m3-path/{m3-p1}',
			'parameters' => [
				'm3-p1' => [
					'name' => 'm3-p1',
					'type' => 'int',
					'description' => 'm3-p1-desc',
					'in' => 'path',
					'required' => true,
					'allowEmpty' => true,
					'deprecated' => true,
					'enum' => null,
				],
				'm3-p2' => [
					'name' => 'm3-p2',
					'type' => 'string',
					'description' => null,
					'in' => 'query',
					'required' => true,
					'allowEmpty' => false,
					'deprecated' => false,
					'enum' => null,
				],
			],
			'responses' => [
				200 => [
					'code' => '200',
					'description' => 'Success',
					'entity' => 'SomeClass[]',
				],
				404 => ['code' => '404', 'description' => 'Not found'],
			],
			'negotiations' => [
				[
					'suffix' => 'json',
					'default' => true,
					'renderer' => 'A\\Middleware\\Implementing\\Class',
				],
				[
					'suffix' => 'xml',
					'default' => true,
					'renderer' => null,
				],
			],
			'attributes' => [
				'pattern' => '/group1-path/group2-path/c1-path/m3-path/(?P<m3-p1>[^/]+)',
			],
			'openApi' => ['controller' => [], 'method' => ['openapi' => '3.0.2']],
			'requestBody' => [
				'description' => 'description',
				'required' => true,
				'validation' => false,
				'entity' => 'A\Class\Which\Implements\Apitte\Core\Mapping\Request\IRequestEntity',
			],
		],
	];

	Assert::same($expected, $serializer->serialize($builder));
});

// Serialize: Exception - duplicate mask parameter - in controller
Toolkit::test(function (): void {
	$serializer = new ArraySerializer();

	$builder = new SchemaBuilder();

	$c1 = $builder->addController('c1-class');
	$c1->setId('c1-id');
	$c1->setPath('{c1-p1}/{c1-p1}');

	// Only pairs Controller + Method are validated, so Method must be defined
	$m1 = $c1->addMethod('m1');
	$m1->setPath('{m1-p1}');

	$m1->addParameter('m1-p1', EndpointParameter::IN_PATH);

	Assert::exception(function () use ($serializer, $builder): void {
		$serializer->serialize($builder);
	}, InvalidStateException::class, 'Duplicate mask parameter "c1-p1" in path "/{c1-p1}/{c1-p1}/{m1-p1}"');
});

// Serialize: Exception - duplicate mask parameter - in method
Toolkit::test(function (): void {
	$serializer = new ArraySerializer();

	$builder = new SchemaBuilder();

	$c1 = $builder->addController('c1-class');
	$c1->setId('c1-id');
	$c1->setPath('{c1-p1}');

	$m1 = $c1->addMethod('m1');
	$m1->setPath('{m1-p1}/{m1-p1}');

	Assert::exception(function () use ($serializer, $builder): void {
		$serializer->serialize($builder);
	}, InvalidStateException::class, 'Duplicate mask parameter "m1-p1" in path "/{c1-p1}/{m1-p1}/{m1-p1}"');
});

// Serialize: Exception - Parameter in mask is not defined in path
Toolkit::test(function (): void {
	$serializer = new ArraySerializer();

	$builder = new SchemaBuilder();

	$c1 = $builder->addController('c1-class');
	$c1->setId('c1-id');

	$m1 = $c1->addMethod('m1');
	$m1->setPath('path');

	$m1->addParameter('m1-p1', EndpointParameter::IN_PATH);

	Assert::exception(function () use ($serializer, $builder): void {
		$serializer->serialize($builder);
	}, InvalidStateException::class, '#[RequestParameter(name="m1-p1", in=path)] is not defined in mask (#[Path] annotations)');
});

// Serialize: Exception - Parameter not in path has the same name as parameter in mask
Toolkit::test(function (): void {
	$serializer = new ArraySerializer();

	$builder = new SchemaBuilder();

	$c1 = $builder->addController('c1-class');
	$c1->setId('c1-id');

	$m1 = $c1->addMethod('m1');
	$m1->setPath('/users/{id}');

	$m1->addParameter('id', EndpointParameter::TYPE_INTEGER)->setIn(EndpointParameter::IN_HEADER);

	Assert::exception(function () use ($serializer, $builder): void {
		$serializer->serialize($builder);
	}, InvalidStateException::class, '#[RequestParameter(name="id", in=header)] has the same name as parameter in mask "/users/{id}", names of parameters must be unique');
});
