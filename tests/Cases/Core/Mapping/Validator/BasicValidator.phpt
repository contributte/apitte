<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\Exception\Api\ValidationException;
use Apitte\Core\Mapping\Validator\BasicValidator;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Mapping\Request\RequiredEntity;

// Missing or invalid required property is reported as validation error instead of accessing uninitialized property
Toolkit::test(function (): void {
	$validator = new BasicValidator();

	foreach ([[], ['title' => []]] as $data) {
		$exception = Assert::exception(
			fn () => $validator->validate((new RequiredEntity())->factory($data)),
			ValidationException::class
		);
		Assert::same(['validation' => ['title' => 'This value should not be null.']], $exception->getContext());
	}

	Assert::noError(fn () => $validator->validate((new RequiredEntity())->factory(['title' => 'bar'])));
});
