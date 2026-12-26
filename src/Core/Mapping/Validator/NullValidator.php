<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping\Validator;

use Override;

class NullValidator implements IEntityValidator
{

	/**
	 * @phpcsSuppress SlevomatCodingStandard.TypeHints.TypeHintDeclaration.MissingParameterTypeHint
	 */
	#[Override]
	public function validate(object $entity): void
	{
		// Hell nothing..
	}

}
