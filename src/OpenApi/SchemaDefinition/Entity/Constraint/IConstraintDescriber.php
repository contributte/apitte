<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

use Symfony\Component\Validator\Constraint;

/**
 * Describes a single Symfony validator constraint in a schema, other constraints are left untouched
 */
interface IConstraintDescriber
{

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	public function describe(array $schema, Constraint $constraint): array;

}
