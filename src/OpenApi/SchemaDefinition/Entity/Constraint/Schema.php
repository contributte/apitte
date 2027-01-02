<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

/**
 * Helpers for schemas described by constraints
 */
final class Schema
{

	/**
	 * OpenAPI 3.1 uses JSON Schema 2020-12 (e.g. "null" type instead of "nullable", numeric exclusive limits)
	 */
	public static function isVersion31(string $version): bool
	{
		return version_compare($version, '3.1', '>=');
	}

	/**
	 * @phpstan-assert-if-true int|float $value
	 */
	public static function isNumber(mixed $value): bool
	{
		return is_int($value) || is_float($value);
	}

	/**
	 * Whether the schema accepts null, schemas without a type accept anything
	 *
	 * @param mixed[] $schema
	 */
	public static function isNullable(array $schema): bool
	{
		if (($schema['nullable'] ?? false) === true || self::hasType($schema, 'null')) {
			return true;
		}

		foreach (['oneOf', 'anyOf'] as $combination) {
			foreach ($schema[$combination] ?? [] as $subSchema) {
				if (is_array($subSchema) && (($subSchema['nullable'] ?? false) === true || self::hasType($subSchema, 'null'))) {
					return true;
				}
			}
		}

		return !isset($schema['type']) && !isset($schema['oneOf']) && !isset($schema['anyOf']) && !isset($schema['allOf']);
	}

	/**
	 * @param mixed[] $schema
	 */
	public static function hasType(array $schema, string $type): bool
	{
		$types = $schema['type'] ?? [];

		return in_array($type, is_array($types) ? $types : [$types], true);
	}

	/**
	 * Whether the schema has the type, optionally nullable
	 *
	 * @param mixed[] $schema
	 */
	public static function hasOnlyType(array $schema, string $type): bool
	{
		$types = $schema['type'] ?? [];
		$types = array_values(array_diff(is_array($types) ? $types : [$types], ['null']));

		return $types === [$type] && !isset($schema['oneOf']) && !isset($schema['anyOf']);
	}

	/**
	 * Adds the length or count limits to the schema, keeps the stricter ones if the schema is already limited
	 *
	 * @param mixed[] $schema
	 * @param array<'minLength'|'maxLength'|'minItems'|'maxItems', int|null> $limits
	 * @return mixed[]
	 */
	public static function withLimits(array $schema, array $limits): array
	{
		foreach ($limits as $keyword => $limit) {
			$current = $schema[$keyword] ?? null;

			if ($limit !== null) {
				$schema[$keyword] = is_int($current)
					? (str_starts_with($keyword, 'min') ? max($current, $limit) : min($current, $limit))
					: $limit;
			}
		}

		return $schema;
	}

	/**
	 * Restricts the schema to at least one of the alternatives, keeps types of unions which use the same keyword
	 *
	 * @param mixed[] $schema
	 * @param list<mixed[]> $alternatives
	 * @return mixed[]
	 */
	public static function withAnyOf(array $schema, array $alternatives): array
	{
		if (!isset($schema['anyOf'])) {
			return [...$schema, 'anyOf' => $alternatives];
		}

		$allOf = is_array($schema['allOf'] ?? null) ? $schema['allOf'] : [];

		return [...$schema, 'allOf' => [...$allOf, ['anyOf' => $alternatives]]];
	}

	/**
	 * Adds the pattern to the schema, validators of constraints skip empty strings
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	public static function withPattern(array $schema, string $pattern, bool $matchesEmpty = false): array
	{
		$rejectsEmpty = is_int($schema['minLength'] ?? null) && $schema['minLength'] > 0;

		return [...$schema, 'pattern' => $matchesEmpty || $rejectsEmpty ? $pattern : sprintf('^$|(?:%s)', $pattern)];
	}

	/**
	 * Restricts the schema to the values, validators of constraints skip null
	 *
	 * @param mixed[] $schema
	 * @param list<mixed> $values
	 * @return mixed[]
	 */
	public static function withEnum(array $schema, array $values): array
	{
		if (self::isNullable($schema) && !in_array(null, $values, true)) {
			$values[] = null;
		}

		return [...$schema, 'enum' => $values];
	}

}
