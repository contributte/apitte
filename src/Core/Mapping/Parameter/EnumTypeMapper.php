<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping\Parameter;

use Apitte\Core\Exception\Runtime\InvalidArgumentTypeException;
use Apitte\Core\Schema\EndpointParameter;

class EnumTypeMapper implements ITypeMapper
{

	/**
	 * @inheritDoc
	 */
	public function normalize(mixed $value, array $options = []): string|int
	{
		/** @var EndpointParameter|null $endpoint */
		$endpoint = $options['endpoint'] ?? null;
		$enumValues = $endpoint?->getEnum() ?? [];

		// Values from request are always strings, compare them as strings, but return value as defined in enum
		if (is_string($value) || is_int($value)) {
			foreach ($enumValues as $enumValue) {
				if ((string) $enumValue === (string) $value) {
					return $enumValue;
				}
			}
		}

		throw new InvalidArgumentTypeException(InvalidArgumentTypeException::TYPE_ENUM);
	}

}
