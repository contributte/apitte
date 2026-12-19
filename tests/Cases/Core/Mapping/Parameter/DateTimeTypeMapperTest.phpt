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

	public function testLimits(): void
	{
		$mapper = new DateTimeTypeMapper();
		$normalize = static fn (string $value): ?string => $mapper->normalize($value)?->format('Y-m-d\\TH:i:s.uP');

		Assert::same('2024-02-29T23:59:59.000000+00:00', $normalize('2024-02-29T23:59:59Z'));
		Assert::same('2024-02-29T00:00:00.500000-11:30', $normalize('2024-02-29T00:00:00.5-11:30'));

		$invalid = [
			'2023-02-29T00:00:00Z', // Not a leap year
			'2023-02-29T00:00:00.5Z',
			'2023-01-01T24:00:00Z',
			'2023-01-01T23:59:60Z',
			'2023-01-01T00:00:00.Z',
			'2023-01-01T00:00:00.1234567Z', // PHP supports microseconds only
			'2023-01-01T00:00:00Z ',
			"2023-01-01T00:00:00Z\0",
			'',
		];

		foreach ($invalid as $value) {
			Assert::exception(static fn () => $mapper->normalize($value), InvalidArgumentTypeException::class);
		}

		// Warning of the previous invalid date does not affect the next one
		Assert::same('2023-02-28T00:00:00.000000+00:00', $normalize('2023-02-28T00:00:00Z'));
	}

}

(new DateTimeTypeMapperTest())->run();
