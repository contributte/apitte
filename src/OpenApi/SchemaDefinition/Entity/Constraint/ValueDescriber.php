<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

use Apitte\OpenApi\SchemaDefinition\BaseDefinition;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Describes lengths, counts, types and choices
 */
class ValueDescriber implements IConstraintDescriber
{

	/**
	 * Symfony types and their JSON Schema counterparts, numeric strings are numeric too, so "numeric" cannot be described
	 */
	private const TYPES = [
		'string' => ['string'],
		'int' => ['integer'],
		'integer' => ['integer'],
		'long' => ['integer'],
		'float' => ['number'],
		'double' => ['number'],
		'real' => ['number'],
		'bool' => ['boolean'],
		'boolean' => ['boolean'],
		// PHP arrays represent JSON objects too, even lists (e.g. {} or {"0": "a"})
		'array' => ['array', 'object'],
		'list' => ['array', 'object'],
	];

	public function __construct(
		private readonly string $version = BaseDefinition::DEFAULT_VERSION,
	)
	{
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	public function describe(array $schema, Constraint $constraint): array
	{
		return match (true) {
			$constraint instanceof Assert\NotBlank => Schema::hasType($schema, 'array')
				? Schema::withLimits($schema, ['minItems' => 1])
				: Schema::withLimits($schema, ['minLength' => 1]),
			$constraint instanceof Assert\Length => $this->describeLength($schema, $constraint),
			$constraint instanceof Assert\Count => Schema::withLimits($schema, [
				'minItems' => $constraint->min,
				'maxItems' => $constraint->max,
			]),
			$constraint instanceof Assert\Type => $this->describeType($schema, (array) $constraint->type),
			$constraint instanceof Assert\Choice => $this->describeChoice($schema, $constraint),
			default => $schema,
		};
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeLength(array $schema, Assert\Length $constraint): array
	{
		// JSON Schema counts code points, lengths counted in bytes, graphemes or in other charsets cannot be described
		if ($constraint->countUnit !== Assert\Length::COUNT_CODEPOINTS || strtoupper($constraint->charset) !== 'UTF-8') {
			return $schema;
		}

		return Schema::withLimits($schema, [
			'minLength' => $constraint->min > 0 ? $constraint->min : null,
			// A normalizer (e.g. trim) may shorten the value before it is measured
			'maxLength' => $constraint->normalizer === null ? $constraint->max : null,
		]);
	}

	/**
	 * Completes the type of untyped schemas (e.g. array items)
	 *
	 * @param mixed[] $schema
	 * @param array<string> $types
	 * @return mixed[]
	 */
	private function describeType(array $schema, array $types): array
	{
		// Type of the property is already described by its PHP type
		if (isset($schema['type'])) {
			return $schema;
		}

		$mapped = [];

		foreach ($types as $type) {
			// Types without JSON Schema counterpart (e.g. classes or ctype_* functions) cannot be described
			$jsonTypes = self::TYPES[strtolower($type)] ?? null;

			if ($jsonTypes === null) {
				return $schema;
			}

			$mapped = [...$mapped, ...$jsonTypes];
		}

		$mapped = array_values(array_unique($mapped));

		if ($mapped === []) {
			return $schema;
		}

		// TypeValidator skips null, which an untyped schema accepts
		$is31 = Schema::isVersion31($this->version);

		if (count($mapped) === 1) {
			return $is31
				? ['type' => [$mapped[0], 'null'], ...$schema]
				: ['type' => $mapped[0], ...$schema, 'nullable' => true];
		}

		// Nullable has no effect without a type next to it in OpenAPI 3.0
		return Schema::withAnyOf($schema, $is31
			? array_map(static fn (string $type): array => ['type' => $type], [...$mapped, 'null'])
			: array_map(static fn (string $type): array => ['type' => $type, 'nullable' => true], $mapped));
	}

	/**
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function describeChoice(array $schema, Assert\Choice $constraint): array
	{
		// Choices provided by a callback, which takes precedence over the listed ones, are unknown and excluded choices cannot be listed
		if (!$constraint->match || $constraint->callback !== null || !is_array($constraint->choices)) {
			return $schema;
		}

		$choices = array_values($constraint->choices);

		// Choices compared with objects (e.g. enum cases) cannot be listed in JSON
		foreach ($choices as $choice) {
			if (!is_scalar($choice) && $choice !== null) {
				return $schema;
			}
		}

		if (!$constraint->multiple) {
			return Schema::withEnum($schema, $choices);
		}

		$items = is_array($schema['items'] ?? null) ? $schema['items'] : [];

		return Schema::withLimits([...$schema, 'items' => [...$items, 'enum' => $choices]], [
			'minItems' => $constraint->min,
			'maxItems' => $constraint->max,
		]);
	}

}
