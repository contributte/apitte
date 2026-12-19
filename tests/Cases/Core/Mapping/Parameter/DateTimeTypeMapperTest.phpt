<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\Exception\Runtime\InvalidArgumentTypeException;
use Apitte\Core\Mapping\Parameter\DateTimeTypeMapper;
use Tester\Assert;
use Tester\TestCase;

final class DateTimeTypeMapperTest extends TestCase
{

	public function testOk(): void
	{
		$mapper = new DateTimeTypeMapper();

		$datetime = $mapper->normalize('2010-12-07T23:00:00Z');
		Assert::type(DateTimeImmutable::class, $datetime);

		$datetime = $mapper->normalize('2010-12-07T23:00:00+01:00');
		Assert::type(DateTimeImmutable::class, $datetime);

		$datetime = $mapper->normalize((new DateTime('now'))->format(DATE_ATOM));
		Assert::type(DateTimeImmutable::class, $datetime);

		// Fractional seconds
		Assert::same('2010-12-07T23:00:00.000000+00:00', $mapper->normalize('2010-12-07T23:00:00.000Z')->format('Y-m-d\\TH:i:s.uP'));
		Assert::same('2010-12-07T23:00:00.123456+01:00', $mapper->normalize('2010-12-07T23:00:00.123456+01:00')->format('Y-m-d\\TH:i:s.uP'));
	}

	public function testFail(): void
	{
		$mapper = new DateTimeTypeMapper();

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('');
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize(null);
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('string');
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize(true);
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('7.12.2010 23:00:00');
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('2010-12-07T23:00:00');
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('2024-02-31T00:00:00+00:00');
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('2024-13-01T00:00:00+00:00');
		}, InvalidArgumentTypeException::class);

		Assert::exception(function () use ($mapper): void {
			$mapper->normalize('2024-01-01T25:00:00+00:00');
		}, InvalidArgumentTypeException::class);
	}

}

(new DateTimeTypeMapperTest())->run();
