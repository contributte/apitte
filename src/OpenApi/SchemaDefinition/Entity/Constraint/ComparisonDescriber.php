<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

use Apitte\OpenApi\SchemaDefinition\BaseDefinition;
use Override;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Describes comparisons with fixed values as limits and enums
 */
class ComparisonDescriber implements IConstraintDescriber
{

	public function __construct(
		private readonly string $version = BaseDefinition::DEFAULT_VERSION,
	)
	{
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	#[Override]
	public function describe(array $schema, Constraint $constraint): array
	{
		return match (true) {
			$constraint instanceof Assert\Range => $this->describeRange($schema, $constraint),
			// Including Positive (greater than 0) and Negative (less than 0)
			$constraint instanceof Assert\GreaterThan => $this->describeLimit($schema, $constraint, 'minimum', true),
			$constraint instanceof Assert\LessThan => $this->describeLimit($schema, $constraint, 'maximum', true),
			// Including PositiveOrZero and NegativeOrZero
			$constraint instanceof Assert\GreaterThanOrEqual => $this->describeLimit($schema, $constraint, 'minimum', false),
			$constraint instanceof Assert\LessThanOrEqual => $this->describeLimit($schema, $constraint, 'maximum', false),
			$constraint instanceof Assert\DivisibleBy => $this->describeDivisibleBy($schema, $constraint),
			$constraint instanceof Assert\IdenticalTo => $this->isScalarComparison($constraint)
				? Schema::withEnum($schema, [$constraint->value])
				: $schema,
			$constraint instanceof Assert\EqualTo => $this->describeEqualTo($schema, $constraint),
			// Loosely equal values are rejected as well, so the schema rejects only a subset of them
			$constraint instanceof Assert\NotEqualTo => $this->isScalarComparison($constraint)
				? [...$schema, 'not' => ['enum' => [$constraint->value]]]
				: $schema,
			$constraint instanceof Assert\NotIdenticalTo => $this->describeNotIdenticalTo($schema, $constraint),
			// IsTrue accepts true, 1 and '1', IsFalse accepts false, 0 and '0'
			$constraint instanceof Assert\IsTrue => $this->describeBoolean($schema, true),
			$constraint instanceof Assert\IsFalse => $this->describeBoolean($schema, false),
			$constraint instanceof Assert\IsNull => [...$schema, 'enum' => [null]],
			default => $schema,
		};
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeRange(array $schema, Assert\Range $constraint): array
	{
		if ($constraint->minPropertyPath === null && Schema::isNumber($constraint->min)) {
			$schema = $this->applyLimit($schema, 'minimum', $constraint->min, false);
		}

		if ($constraint->maxPropertyPath === null && Schema::isNumber($constraint->max)) {
			$schema = $this->applyLimit($schema, 'maximum', $constraint->max, false);
		}

		return $schema;
	}

	/**
	 * @param mixed[] $schema
	 * @param 'minimum'|'maximum' $limit
	 * @return mixed[]
	 */
	private function describeLimit(array $schema, Assert\AbstractComparison $constraint, string $limit, bool $exclusive): array
	{
		$value = $constraint->value;

		// Comparisons with other properties or non-numeric values (e.g. dates) cannot be described
		if ($constraint->propertyPath !== null || !Schema::isNumber($value)) {
			return $schema;
		}

		return $this->applyLimit($schema, $limit, $value, $exclusive);
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeDivisibleBy(array $schema, Assert\DivisibleBy $constraint): array
	{
		// Divisibility by floats is checked with a tolerance, multipleOf is exact
		if (
			$constraint->propertyPath !== null
			|| !is_int($constraint->value)
			|| $constraint->value === 0
			|| !Schema::hasOnlyType($schema, 'integer')
		) {
			return $schema;
		}

		return [...$schema, 'multipleOf' => abs($constraint->value)];
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeEqualTo(array $schema, Assert\EqualTo $constraint): array
	{
		// Loose comparison, only non-numeric strings compared with strings are equal to themselves alone
		if (
			$constraint->propertyPath !== null
			|| !is_string($constraint->value)
			|| is_numeric($constraint->value)
			|| !Schema::hasOnlyType($schema, 'string')
		) {
			return $schema;
		}

		return Schema::withEnum($schema, [$constraint->value]);
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeBoolean(array $schema, bool $value): array
	{
		return match (true) {
			Schema::hasOnlyType($schema, 'boolean') => Schema::withEnum($schema, [$value]),
			Schema::hasOnlyType($schema, 'integer') => Schema::withEnum($schema, [(int) $value]),
			Schema::hasOnlyType($schema, 'string') => Schema::withEnum($schema, [(string) (int) $value]),
			default => $schema,
		};
	}

	/**
	 * Applies a limit, keeps the stricter one if the schema is already limited
	 *
	 * Exclusive limits are boolean flags in OpenAPI 3.0 and numbers in OpenAPI 3.1
	 *
	 * @param mixed[] $schema
	 * @param 'minimum'|'maximum' $limit
	 * @return mixed[]
	 */
	private function applyLimit(array $schema, string $limit, int|float $value, bool $exclusive): array
	{
		$keyword = 'exclusive' . ucfirst($limit);
		$isStricter = static fn (int|float $a, int|float $b): bool => $limit === 'minimum' ? $a > $b : $a < $b;

		// Both keywords are independent numbers and both apply
		if (Schema::isVersion31($this->version)) {
			$key = $exclusive ? $keyword : $limit;
			$current = $schema[$key] ?? null;

			return !Schema::isNumber($current) || $isStricter($value, $current)
				? [...$schema, $key => $value]
				: $schema;
		}

		$current = $schema[$limit] ?? null;

		if (Schema::isNumber($current)) {
			$currentExclusive = ($schema[$keyword] ?? false) === true;
			$replace = $isStricter($value, $current) || (!$isStricter($current, $value) && $exclusive && !$currentExclusive);

			if (!$replace) {
				return $schema;
			}
		}

		$schema[$limit] = $value;

		if ($exclusive) {
			$schema[$keyword] = true;
		} else {
			unset($schema[$keyword]);
		}

		return $schema;
	}

	/**
	 * JSON Schema compares numbers by value (1 and 1.0 are equal, 1.0 is even an integer), unlike the identity of PHP values,
	 * so only strings and booleans can be described
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeNotIdenticalTo(array $schema, Assert\NotIdenticalTo $constraint): array
	{
		$value = $constraint->value;
		$type = match (true) {
			is_string($value) => 'string',
			is_bool($value) => 'boolean',
			default => null,
		};

		if ($constraint->propertyPath !== null || $type === null || !Schema::hasOnlyType($schema, $type)) {
			return $schema;
		}

		return [...$schema, 'not' => ['enum' => [$value]]];
	}

	private function isScalarComparison(Assert\AbstractComparison $constraint): bool
	{
		return $constraint->propertyPath === null && is_scalar($constraint->value);
	}

}
