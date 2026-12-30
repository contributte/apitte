<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\Http\ApiRequest;
use Contributte\Psr7\Psr7ServerRequest;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Mapping\Request\NumbersEntity;

// Numbers with a fractional part are not truncated to int
Toolkit::test(function (): void {
	foreach (['1.5', '-0.5', '"1.5"', '"15e-1"'] as $value) {
		$request = new ApiRequest(new Psr7ServerRequest('POST', '/', [], sprintf('{"int": %1$s, "nullableInt": %1$s}', $value)));
		$entity = (new NumbersEntity())->fromRequest($request);

		Assert::type(NumbersEntity::class, $entity);
		Assert::same([], $entity->toArray(), $value);
	}
});

// Numbers with a fractional part in query parameters are not truncated to int
Toolkit::test(function (): void {
	$request = (new ApiRequest(new Psr7ServerRequest('GET', '/')))->withQueryParams(['int' => '1.5', 'nullableInt' => '2']);
	$entity = (new NumbersEntity())->fromRequest($request);

	Assert::type(NumbersEntity::class, $entity);
	Assert::same(['nullableInt' => 2], $entity->toArray());
});

// Numbers without a fractional part are converted to int
Toolkit::test(function (): void {
	foreach (['7', '7.0', '70e-1', '"7"', '"7.0"'] as $value) {
		$request = new ApiRequest(new Psr7ServerRequest('POST', '/', [], sprintf('{"int": %s, "nullableInt": null}', $value)));
		$entity = (new NumbersEntity())->fromRequest($request);

		Assert::type(NumbersEntity::class, $entity);
		Assert::same(['int' => 7, 'nullableInt' => null], $entity->toArray(), $value);
	}
});

// Properties accepting fractional numbers are not affected
Toolkit::test(function (): void {
	$request = new ApiRequest(new Psr7ServerRequest('POST', '/', [], '{"float": 1.5, "union": 1.5, "mixed": 1.5}'));
	$entity = (new NumbersEntity())->fromRequest($request);

	Assert::type(NumbersEntity::class, $entity);
	Assert::same(['float' => 1.5, 'union' => 1.5, 'mixed' => 1.5], $entity->toArray());
});
