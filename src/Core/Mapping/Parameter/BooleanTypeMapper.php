<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping\Parameter;

use Apitte\Core\Exception\Runtime\InvalidArgumentTypeException;
use Override;

class BooleanTypeMapper implements ITypeMapper
{

	/**
	 * @inheritDoc
	 */
	#[Override]
	public function normalize(mixed $value, array $options = []): ?bool
	{
		if ($value === 'true' || $value === true) {
			return true;
		}

		if ($value === 'false' || $value === false) {
			return false;
		}

		throw new InvalidArgumentTypeException(InvalidArgumentTypeException::TYPE_BOOLEAN);
	}

}
