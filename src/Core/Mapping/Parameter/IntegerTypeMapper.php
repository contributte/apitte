<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping\Parameter;

use Apitte\Core\Exception\Runtime\InvalidArgumentTypeException;

class IntegerTypeMapper implements ITypeMapper
{

	/**
	 * @inheritDoc
	 */
	public function normalize(mixed $value, array $options = []): int
	{
		if (is_int($value)) {
			return $value;
		}

		if (is_string($value) && preg_match('#^([+-]?)0*([0-9]+)\z#', $value, $matches) === 1) {
			$int = (int) $value;

			// Numbers out of integer range would be silently clamped by the cast
			$canonical = ($matches[1] === '-' && $matches[2] !== '0' ? '-' : '') . $matches[2];

			if ((string) $int === $canonical) {
				return $int;
			}
		}

		throw new InvalidArgumentTypeException(InvalidArgumentTypeException::TYPE_INTEGER);
	}

}
