<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\Http\ApiRequest;
use Contributte\Psr7\Psr7ServerRequest;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Mapping\Request\EnumsEntity;
use Tests\Fixtures\Mapping\Request\NumbersEntity;
use Tests\Fixtures\ResponseEntity\IntBackedEnum;
use Tests\Fixtures\ResponseEntity\StringBackedEnum;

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

// Values of backed enums are converted to their cases
Toolkit::test(function (): void {
	$string = StringBackedEnum::cases()[0];
	$int = IntBackedEnum::cases()[0];

	foreach ([$int->value, (float) $int->value, (string) $int->value] as $value) {
		$body = json_encode(['string' => $string->value, 'nullable' => $string->value, 'int' => $value, 'union' => $string->value], JSON_PRESERVE_ZERO_FRACTION);
		$entity = (new EnumsEntity())->fromRequest(new ApiRequest(new Psr7ServerRequest('POST', '/', [], (string) $body)));

		Assert::type(EnumsEntity::class, $entity);
		Assert::same(['string' => $string, 'nullable' => $string, 'int' => $int, 'union' => $string->value], $entity->toArray());
	}

	$request = (new ApiRequest(new Psr7ServerRequest('GET', '/')))->withQueryParams(['string' => $string->value, 'int' => (string) $int->value]);
	$entity = (new EnumsEntity())->fromRequest($request);

	Assert::type(EnumsEntity::class, $entity);
	Assert::same(['string' => $string, 'int' => $int], $entity->toArray());

	$entity = (new EnumsEntity())->factory(['string' => $string, 'nullable' => null]);
	Assert::same(['string' => $string, 'nullable' => null], $entity->toArray());
});

// Invalid values of enums leave the properties uninitialized, pure enums are not converted
Toolkit::test(function (): void {
	foreach (['"unknown"', '""', '1.5', '123456', 'true', '[]', '{"a": 1}'] as $value) {
		$body = sprintf('{"string": %1$s, "nullable": %1$s, "int": %1$s, "pure": "Alpha"}', $value);
		$entity = (new EnumsEntity())->fromRequest(new ApiRequest(new Psr7ServerRequest('POST', '/', [], $body)));

		Assert::type(EnumsEntity::class, $entity);
		Assert::same([], $entity->toArray(), $value);
	}
});
