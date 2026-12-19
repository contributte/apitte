<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping\Parameter;

use Apitte\Core\Exception\Runtime\InvalidArgumentTypeException;
use DateTimeImmutable;
use ValueError;

class DateTimeTypeMapper implements ITypeMapper
{

	/**
	 * @inheritDoc
	 */
	public function normalize(mixed $value, array $options = []): ?DateTimeImmutable
	{
		if (!is_string($value)) {
			throw new InvalidArgumentTypeException(InvalidArgumentTypeException::TYPE_DATETIME);
		}

		try {
			// Fractional seconds are optional (RFC 3339)
			$value = DateTimeImmutable::createFromFormat(str_contains($value, '.') ? 'Y-m-d\\TH:i:s.uP' : DATE_ATOM, $value);
		} catch (ValueError) {
			throw new InvalidArgumentTypeException(InvalidArgumentTypeException::TYPE_DATETIME);
		}

		// Invalid dates (e.g. February 31) are rolled over to the next month with a warning
		$errors = DateTimeImmutable::getLastErrors();

		if ($value !== false && ($errors === false || $errors['warning_count'] === 0)) {
			return $value;
		}

		throw new InvalidArgumentTypeException(InvalidArgumentTypeException::TYPE_DATETIME);
	}

}
