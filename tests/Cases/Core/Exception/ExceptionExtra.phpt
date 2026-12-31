<?php declare(strict_types = 1);

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Exception\Api\ServerErrorException;
use Apitte\Core\Exception\Api\ValidationException;
use Apitte\Core\Exception\Logical\InvalidArgumentException;
use Apitte\Core\Http\ApiResponse;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

Toolkit::test(static function (): void {
	$previous = new Exception('previous');

	$exception = ClientErrorException::create()
		->withCode(ApiResponse::S406_NOT_ACCEPTABLE)
		->withMessage('test')
		->withPrevious($previous)
		->withTypedContext('foo', 'bar');

	Assert::same(ApiResponse::S406_NOT_ACCEPTABLE, $exception->getCode());
	Assert::same('test', $exception->getMessage());
	Assert::same($previous, $exception->getPrevious());
	Assert::same(['foo' => 'bar'], $exception->getContext());
});

// Code set by withCode() must be in the same range as code passed to constructor
Toolkit::test(static function (): void {
	Assert::exception(
		static fn () => ClientErrorException::create()->withCode(ApiResponse::S200_OK),
		InvalidArgumentException::class,
		'%a% code could be only in range from 400 to 499'
	);
	Assert::exception(
		static fn () => ValidationException::create()->withCode(0),
		InvalidArgumentException::class,
		'%a% code could be only in range from 400 to 499'
	);
	Assert::exception(
		static fn () => ServerErrorException::create()->withCode(ApiResponse::S404_NOT_FOUND),
		InvalidArgumentException::class,
		'%a% code could be only in range from 500 to 599'
	);

	Assert::same(ApiResponse::S503_SERVICE_UNAVAILABLE, ServerErrorException::create()->withCode(ApiResponse::S503_SERVICE_UNAVAILABLE)->getCode());
});

// Code passed to constructor is validated, limits of the range are allowed
Toolkit::test(static function (): void {
	foreach ([399, 500] as $code) {
		Assert::exception(
			static fn () => new ClientErrorException('test', $code),
			InvalidArgumentException::class,
			'%a% code could be only in range from 400 to 499'
		);
	}

	foreach ([499, 600] as $code) {
		Assert::exception(
			static fn () => new ServerErrorException('test', $code),
			InvalidArgumentException::class,
			'%a% code could be only in range from 500 to 599'
		);
	}

	foreach ([400, 499] as $code) {
		Assert::same($code, (new ClientErrorException('test', $code))->getStatusCode());
	}

	foreach ([500, 599] as $code) {
		Assert::same($code, (new ServerErrorException('test', $code))->getStatusCode());
	}
});
