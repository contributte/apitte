<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity;

use Apitte\OpenApi\SchemaDefinition\BaseDefinition;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\ComparisonDescriber;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\FormatDescriber;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\IConstraintDescriber;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\Schema;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\ValidationGroups;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\ValueDescriber;
use ReflectionAttribute;
use ReflectionProperty;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Describes Symfony validator constraints in OpenAPI schemas
 *
 * Requires symfony/validator (e.g. via contributte/validator), the entity adapter uses it only if the package is installed.
 * Constraints which cannot be expressed by a schema (e.g. Callback, Expression or checksums) are skipped,
 * so the schema never rejects a value accepted by the validator.
 */
class ConstraintSchemaMapper
{

	private readonly ValidationGroups $groups;

	/** @var list<IConstraintDescriber> */
	private readonly array $describers;

	/**
	 * @param list<string> $groups Validation groups, constraints of other groups are skipped
	 */
	public function __construct(
		private readonly string $version = BaseDefinition::DEFAULT_VERSION,
		array $groups = [Constraint::DEFAULT_GROUP],
	)
	{
		$this->groups = new ValidationGroups($groups);
		$this->describers = [
			new ValueDescriber($version),
			new ComparisonDescriber($version),
			new FormatDescriber(),
		];
	}

	/**
	 * Applies Symfony validator constraints of the property to its schema
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	public function apply(array $schema, ReflectionProperty $property): array
	{
		$attributes = $property->getAttributes(Constraint::class, ReflectionAttribute::IS_INSTANCEOF);

		return $this->applyConstraints(
			$schema,
			array_map(static fn (ReflectionAttribute $attribute): Constraint => $attribute->newInstance(), $attributes),
		);
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	public function applyConstraint(array $schema, Constraint $constraint): array
	{
		if (!$this->groups->includes($constraint)) {
			return $schema;
		}

		foreach ($this->describers as $describer) {
			$schema = $describer->describe($schema, $constraint);
		}

		// Composite constraints
		return match (true) {
			$constraint instanceof Assert\All => $this->applyAll($schema, $constraint),
			$constraint instanceof Assert\Collection => $this->applyCollection($schema, $constraint),
			$constraint instanceof Assert\AtLeastOneOf => $this->applyAtLeastOneOf($schema, $constraint),
			$constraint instanceof Assert\Sequentially, $constraint instanceof Assert\Compound => $this->applyConstraints(
				$schema,
				$this->getNestedConstraints($constraint),
			),
			default => $schema,
		};
	}

	/**
	 * @param mixed[] $schema
	 * @param list<Constraint> $constraints
	 * @return mixed[]
	 */
	private function applyConstraints(array $schema, array $constraints): array
	{
		// Lengths are described first, patterns depend on whether the empty string is allowed
		usort($constraints, fn (Constraint $a, Constraint $b): int => $this->limitsLength($b) <=> $this->limitsLength($a));

		foreach ($constraints as $constraint) {
			$schema = $this->applyConstraint($schema, $constraint);
		}

		return $schema;
	}

	private function limitsLength(Constraint $constraint): bool
	{
		return $constraint instanceof Assert\NotBlank || $constraint instanceof Assert\Length;
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function applyAll(array $schema, Assert\All $constraint): array
	{
		$items = $this->applyConstraints(
			is_array($schema['items'] ?? null) ? $schema['items'] : [],
			$this->getNestedConstraints($constraint),
		);

		// An empty array would be serialized as a JSON array instead of an empty Schema Object
		return $items !== [] ? [...$schema, 'items' => $items] : $schema;
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function applyCollection(array $schema, Assert\Collection $constraint): array
	{
		/** @var array<int|string, mixed> $properties Numeric field names become integer keys */
		$properties = [];
		$required = [];

		foreach ($constraint->fields as $name => $field) {
			$fieldSchema = $this->applyConstraints([], $this->getNestedConstraints($field));

			// An empty array would be serialized as a JSON array instead of an empty Schema Object
			$properties[$name] = $fieldSchema === [] ? (object) [] : $fieldSchema;

			if (!$constraint->allowMissingFields && !$field instanceof Assert\Optional) {
				$required[] = (string) $name;
			}
		}

		$schema = $this->applyCollectionType($schema, $required);

		return [
			...$schema,
			// A list (e.g. empty or with integer keys) would be serialized as a JSON array instead of an object
			'properties' => array_is_list($properties) ? (object) $properties : $properties,
			...($required !== [] ? ['required' => $required] : []),
			...(!$constraint->allowExtraFields ? ['additionalProperties' => false] : []),
		];
	}

	/**
	 * Request bodies are decoded to PHP arrays, so JSON arrays are validated by Collection too
	 *
	 * Only a required field which is not an integer key rejects every JSON array. Collection skips null.
	 *
	 * @param mixed[] $schema
	 * @param list<string> $required
	 * @return mixed[]
	 */
	private function applyCollectionType(array $schema, array $required): array
	{
		$nullable = Schema::isNullable($schema);
		$objectOnly = array_filter($required, static fn (string $name): bool => !ctype_digit($name)) !== [];
		$types = $objectOnly ? ['object'] : ['object', 'array'];

		if (Schema::isVersion31($this->version)) {
			$types = $nullable ? [...$types, 'null'] : $types;

			return [...$schema, 'type' => count($types) === 1 ? $types[0] : $types];
		}

		// OpenAPI 3.0 has no type lists, an untyped schema accepts both
		if (!$objectOnly) {
			unset($schema['type']);

			return $schema;
		}

		return $nullable ? [...$schema, 'type' => 'object', 'nullable' => true] : [...$schema, 'type' => 'object'];
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function applyAtLeastOneOf(array $schema, Assert\AtLeastOneOf $constraint): array
	{
		$alternatives = [];

		foreach ($this->getNestedConstraints($constraint) as $nestedConstraint) {
			$alternative = $this->applyConstraint([], $nestedConstraint);

			// An indescribable alternative accepts anything, so the whole constraint cannot be described
			if ($alternative === []) {
				return $schema;
			}

			$alternatives[] = $alternative;
		}

		return $alternatives !== [] ? Schema::withAnyOf($schema, $alternatives) : $schema;
	}

	/**
	 * @return list<Constraint>
	 */
	private function getNestedConstraints(Constraint $constraint): array
	{
		$nested = property_exists($constraint, 'constraints') ? $constraint->constraints : [];
		$nested = is_array($nested) ? $nested : [$nested];

		return array_values(array_filter($nested, static fn (mixed $item): bool => $item instanceof Constraint));
	}

}
