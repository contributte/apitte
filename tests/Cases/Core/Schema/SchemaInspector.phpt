<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\Schema;
use Apitte\Core\Schema\SchemaInspector;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// GetEndpointsByTag: empty
Toolkit::test(function (): void {
	$schema = new Schema();

	$handler = new EndpointHandler('class', 'method');

	$e1 = new Endpoint($handler);
	$e1->addTag('bar', 'bar1');
	$schema->addEndpoint($e1);

	$inspector = new SchemaInspector($schema);

	Assert::same([], $inspector->getEndpointsByTag('foo'));
});

// GetEndpointsByTag: by name
Toolkit::test(function (): void {
	$schema = new Schema();

	$handler = new EndpointHandler('class', 'method');

	$e1 = new Endpoint($handler);
	$e1->addTag('foo', 'foo1');
	$schema->addEndpoint($e1);

	$e2 = new Endpoint($handler);
	$e2->addTag('foo', 'foo2');
	$schema->addEndpoint($e2);

	$e3 = new Endpoint($handler);
	$e3->addTag('foo', 'foo3');
	$schema->addEndpoint($e3);

	$e4 = new Endpoint($handler);
	$e4->addTag('bar', 'bar1');
	$schema->addEndpoint($e4);

	$inspector = new SchemaInspector($schema);

	Assert::same([$e1, $e2, $e3], $inspector->getEndpointsByTag('foo'));
});

// GetEndpointsByTag: by name and value
Toolkit::test(function (): void {
	$schema = new Schema();

	$handler = new EndpointHandler('class', 'method');

	$e1 = new Endpoint($handler);
	$e1->addTag('foo', 'foo1');
	$schema->addEndpoint($e1);

	$e2 = new Endpoint($handler);
	$e2->addTag('foo', 'foo2');
	$schema->addEndpoint($e2);

	$e3 = new Endpoint($handler);
	$e3->addTag('foo', 'foo3');
	$schema->addEndpoint($e3);

	$e4 = new Endpoint($handler);
	$e4->addTag('bar', 'bar1');
	$schema->addEndpoint($e4);

	$inspector = new SchemaInspector($schema);

	Assert::same([$e1], $inspector->getEndpointsByTag('foo', 'foo1'));
});

// GetEndpointsByTag: values of all types, tag without value does not match any requested value
Toolkit::test(function (): void {
	$schema = new Schema();
	$endpoints = [];

	foreach (['none' => null, 'string' => 'public', 'number' => 2, 'list' => ['public', 'beta'], 'empty' => ''] as $name => $value) {
		$endpoints[$name] = new Endpoint(new EndpointHandler('class', $name));
		$endpoints[$name]->addTag('access', $value);
		$schema->addEndpoint($endpoints[$name]);
	}

	$schema->addEndpoint(new Endpoint(new EndpointHandler('class', 'untagged')));

	$inspector = new SchemaInspector($schema);

	Assert::same([$endpoints['string'], $endpoints['list']], $inspector->getEndpointsByTag('access', 'public'));
	Assert::same([$endpoints['list']], $inspector->getEndpointsByTag('access', 'beta'));
	Assert::same([$endpoints['number']], $inspector->getEndpointsByTag('access', '2'));
	Assert::same([], $inspector->getEndpointsByTag('access', 'private'));
	Assert::same(array_values($endpoints), $inspector->getEndpointsByTag('access'));
	Assert::same([], $inspector->getEndpointsByTag('role', 'public'));
});
