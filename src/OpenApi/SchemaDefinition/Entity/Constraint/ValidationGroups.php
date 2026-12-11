<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

use Symfony\Component\Validator\Constraint;

/**
 * Validation groups of described constraints
 */
class ValidationGroups
{

	/**
	 * @param list<string> $groups
	 */
	public function __construct(
		private readonly array $groups = [Constraint::DEFAULT_GROUP],
	)
	{
	}

	public function includes(Constraint $constraint): bool
	{
		return array_intersect($constraint->groups ?? [Constraint::DEFAULT_GROUP], $this->groups) !== [];
	}

}
