<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity;

use Apitte\Core\Exception\Logical\InvalidArgumentException;
use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\OpenApi\SchemaDefinition\BaseDefinition;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\CascadeResolver;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\Schema;
use Apitte\OpenApi\SchemaDefinition\Entity\Constraint\ValidationGroups;
use BackedEnum;
use DateTimeInterface;
use Nette\Utils\Reflection;
use Nette\Utils\Strings;
use Nette\Utils\Type;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionEnum;
use ReflectionFunctionAbstract;
use ReflectionNamedType;
use ReflectionProperty;
use Reflector;
use RuntimeException;
use Symfony\Component\Validator\Constraint;
use UnitEnum;

class EntityAdapter implements IEntityAdapter
{

	/**
	 * Generic arguments of a type including nested ones, e.g. <string, list<int>>
	 */
	private const GENERICS = '<(?:[^<>]|(?&generics))*>';

	/**
	 * Constraints of nested objects are described only if the validator cascades into them
	 */
	private bool $describeConstraints = true;

	/**
	 * @param list<string> $validationGroups Validation groups of constraints described in schemas (if symfony/validator is installed)
	 */
	public function __construct(
		private array $validationGroups = ['Default'],
	)
	{
	}

	/**
	 * @return mixed[]
	 */
	public function getMetadata(string $type, string $version = BaseDefinition::DEFAULT_VERSION): array
	{
		// Ignore brackets (not supported by schema)
		$type = str_replace(['(', ')'], '', $type);

		// Normalize null type
		$type = str_replace('?', 'null|', $type);

		// Unions and intersections in generic arguments belong to the nested type
		$outerType = Strings::replace($type, '#(?<generics>' . self::GENERICS . ')#');
		$usesUnionType = str_contains($outerType, '|');
		$usesIntersectionType = str_contains($outerType, '&');

		// Get schema for all possible types
		if ($usesUnionType || $usesIntersectionType) {
			$types = $this->splitType($type, '&|');

			// Filter out duplicate definitions
			$types = array_map(fn (string $type): string => $this->normalizeType($type), $types);
			$types = array_unique($types);

			$nullKey = array_search('null', $types, true);
			$isNullable = $nullKey !== false;

			// Remove null from other types
			if ($nullKey !== false) {
				unset($types[$nullKey]);
			}

			// Types contain single, nullable value
			if (count($types) === 1) {
				$metadata = $this->getMetadata(current($types), $version);

				return $isNullable ? $this->applyNullable($metadata, $version) : $metadata;
			}

			$resolvedTypes = [];

			foreach ($types as $subType) {
				$resolvedTypes[] = $this->getMetadata($subType, $version);
			}

			if ($usesUnionType && $usesIntersectionType) {
				$schemaCombination = 'anyOf';
			} elseif ($usesUnionType) {
				$schemaCombination = 'oneOf';
			} else {
				$schemaCombination = 'allOf';
			}

			$metadata = [$schemaCombination => $resolvedTypes];

			return $isNullable ? $this->applyNullable($metadata, $version) : $metadata;
		}

		// Get schema for array
		if (str_ends_with($type, '[]')) {
			$subType = substr($type, 0, -2);

			return [
				'type' => 'array',
				'items' => $this->getMetadata($subType, $version),
			];
		}

		// Generic type
		if (($m = Strings::match($type, '~^([^<]+)<(.+)>$~')) !== null) {
			$baseType = $this->normalizeType($m[1]);
			$arguments = $this->splitType($m[2], ',');

			// Arguments of other types (e.g. int<0, 10> or class-string<Foo>) are not described
			if (strtolower($baseType) !== 'array' || $arguments === []) {
				return $this->getMetadata($baseType, $version);
			}

			if (count($arguments) === 1) {
				return [
					'type' => 'array',
					'items' => $this->getMetadata($arguments[0], $version),
				];
			}

			return [
				'type' => 'object',
				'additionalProperties' => $this->getMetadata($arguments[1], $version),
			];
		}

		// Get schema for enum (backed enums are represented by their values, pure enums by their case names)
		if (enum_exists($type)) {
			return $this->getEnumMetadata($type);
		}

		// Get schema for class
		if (class_exists($type) || is_a($type, DateTimeInterface::class, true)) {
			// String is converted to DateTimeInterface internally in core
			if (is_a($type, DateTimeInterface::class, true)) {
				return [
					'type' => 'string',
					'format' => 'date-time',
				];
			}

			return [
				'type' => 'object',
				'properties' => $this->getProperties($type, $version),
			];
		}

		$lower = strtolower($type);

		// For php and phpstan is mixed absolutely anything, including null -> write in schema property accepts anything
		if ($lower === 'mixed') {
			return $this->applyNullable([], $version);
		}

		if ($lower === 'object' || interface_exists($type)) {
			return [
				'type' => 'object',
			];
		}

		// Get schema for scalar type
		return [
			'type' => $this->phpScalarTypeToOpenApiType($type),
		];
	}

	/**
	 * @return mixed[]
	 */
	protected function getProperties(string $type, string $version = BaseDefinition::DEFAULT_VERSION): array
	{
		if (!class_exists($type)) {
			return [];
		}

		$ref = new ReflectionClass($type);
		$properties = $ref->getProperties(ReflectionProperty::IS_PUBLIC);
		$data = [];

		foreach ($properties as $property) {
			$propertyType = $this->getPropertyType($property) ?? 'string';

			// Self-reference isn't supported
			if ($propertyType === $type) {
				$propertyType = 'object';
			}

			if (str_ends_with($propertyType, '[]')) {
				$subType = Strings::replace($propertyType, '#\\[\\]#', '');

				if ($subType === $type) {
					$propertyType = 'object';
				}
			}

			if (str_contains($propertyType, '<')) {
				$propertyType = Strings::replace($propertyType, '#(?<![\w\\\\])' . preg_quote($type, '#') . '(?![\w\\\\])#', 'object');
			}

			$describeConstraints = $this->describeConstraints;
			$this->describeConstraints = $describeConstraints && $this->isCascaded($property, $ref);

			try {
				$metadata = $this->getMetadata($propertyType, $version);
			} finally {
				$this->describeConstraints = $describeConstraints;
			}

			$data[$property->getName()] = $describeConstraints
				? $this->applyConstraints($metadata, $property, $version)
				: $metadata;
		}

		return $data;
	}

	/**
	 * @param class-string<UnitEnum> $type
	 * @return mixed[]
	 */
	protected function getEnumMetadata(string $type): array
	{
		$enum = new ReflectionEnum($type);
		$backingType = $enum->getBackingType();

		if ($backingType instanceof ReflectionNamedType && is_subclass_of($type, BackedEnum::class)) {
			return [
				'type' => $this->phpScalarTypeToOpenApiType($backingType->getName()),
				'enum' => array_map(static fn (BackedEnum $case): int|string => $case->value, $type::cases()),
			];
		}

		return [
			'type' => 'string',
			'enum' => array_map(static fn (UnitEnum $case): string => $case->name, $type::cases()),
		];
	}

	/**
	 * Applies Symfony validator constraints of the property to its schema, if symfony/validator is installed
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	protected function applyConstraints(
		array $schema,
		ReflectionProperty $property,
		string $version = BaseDefinition::DEFAULT_VERSION,
	): array
	{
		// symfony/validator is an optional dependency
		if (!class_exists(Constraint::class)) {
			return $schema;
		}

		return (new ConstraintSchemaMapper($version, $this->validationGroups))->apply($schema, $property);
	}

	/**
	 * Whether the validator cascades into the object of the property (Valid or Cascade), if symfony/validator is installed
	 *
	 * @param ReflectionClass<object> $class
	 */
	protected function isCascaded(ReflectionProperty $property, ReflectionClass $class): bool
	{
		// symfony/validator is an optional dependency
		if (!class_exists(Constraint::class)) {
			return false;
		}

		return (new CascadeResolver(new ValidationGroups($this->validationGroups)))->isCascaded($property, $class);
	}

	/**
	 * Converts scalar types (including phpdoc types and reserved words) to open api types
	 */
	protected function phpScalarTypeToOpenApiType(string $type): string
	{
		// Mixed and null not included, they are handled their own special way
		static $map = [
			'int' => 'integer',
			'float' => 'number',
			'bool' => 'boolean',
			'string' => 'string',
			'array' => 'array',
		];

		$type = $this->normalizeType($type);
		$lower = strtolower($type);

		if (!array_key_exists($lower, $map)) {
			throw new InvalidArgumentException(sprintf('Unsupported or unconvertible variable type \'%s\'', $type));
		}

		return $map[$lower];
	}

	protected function normalizeType(string $type): string
	{
		static $map = [
			'integer' => 'int',
			'double' => 'float',
			'numeric' => 'float',
			'boolean' => 'bool',
			'false' => 'bool',
			'true' => 'bool',
			// PHPStan types
			'positive-int' => 'int',
			'negative-int' => 'int',
			'non-negative-int' => 'int',
			'non-positive-int' => 'int',
			'non-empty-string' => 'string',
			'non-falsy-string' => 'string',
			'numeric-string' => 'string',
			'literal-string' => 'string',
			'class-string' => 'string',
			'list' => 'array',
			'non-empty-list' => 'array',
			'non-empty-array' => 'array',
		];

		return $map[strtolower($type)] ?? $type;
	}

	/**
	 * Splits a type by any of given separators, those in generic arguments are kept
	 *
	 * @return list<string>
	 */
	private function splitType(string $type, string $separators): array
	{
		$matches = Strings::matchAll($type, '#(?:(?<generics>' . self::GENERICS . ')|[^<>\s' . $separators . '])+#');

		return array_column($matches, 0);
	}

	private function getPropertyType(ReflectionProperty $property): ?string
	{
		$nativeType = null;

		if (($type = Type::fromReflection($property)) !== null) {
			$nativeType = $this->getNativePropertyType($type, $property);

			// If type is array/mixed or union/intersection of it, try to get more information from annotations
			if (Strings::match($nativeType, '#[|&]?(array|mixed)[|&]?#') === null) {
				return $nativeType;
			}
		}

		$annotation = $this->parseAnnotation($property, 'var');

		if ($annotation === null) {
			return $nativeType;
		}

		if (($type = preg_replace('#[\s*]+#', '', $annotation)) !== null) {
			$class = Reflection::getPropertyDeclaringClass($property);

			return preg_replace_callback('#[\w\\\\-]+#', function ($m) use ($class): string {
				static $phpdocKnownTypes = [
					// phpcs:disable
					'bool', 'boolean', 'false', 'true',
					'int', 'integer',
					'float', 'double',
					'string', 'numeric', 'mixed', 'object',
					// phpcs:enable
				];

				$lower = $m[0];

				// Limits of integers, e.g. int<0, max>
				if (is_numeric($lower)) {
					return $lower;
				}

				if (in_array($lower, $phpdocKnownTypes, true) || $lower === 'list' || str_contains($lower, '-')) {
					return $this->normalizeType($lower);
				}

				// Self-reference not supported
				if (in_array($lower, ['static', 'self'], true)) {
					return 'object';
				}

				return Reflection::expandClassName($m[0], $class);
			}, $type);
		}

		return null;
	}

	/**
	 * @param ReflectionClass<object>|ReflectionClassConstant|ReflectionProperty|ReflectionFunctionAbstract $ref
	 */
	private function parseAnnotation(Reflector $ref, string $name): ?string
	{
		if (!Reflection::areCommentsAvailable()) {
			throw new InvalidStateException('You have to enable phpDoc comments in opcode cache.');
		}

		// Type ends with the first whitespace outside of generic arguments
		$re = '#[\s*]@' . preg_quote($name, '#') . '(?=\s|$)(?:[ \t]+((?!@)(?:(?<generics>' . self::GENERICS . ')|\S)+))?#';

		$comment = $ref->getDocComment();

		if ($comment === false) {
			return null;
		}

		return Strings::match(trim($comment, '/*'), $re)[1] ?? null;
	}

	private function getNativePropertyType(Type $type, ReflectionProperty $property): string
	{
		$names = array_map(strval(...), $type->getTypes());

		if ($type->isSimple() && count($names) === 1) {
			return $names[0];
		}

		if ($type->isUnion() || ($type->isSimple() && count($names) === 2) // nullable type is single but returns name of type and null in names
		) {
			return implode('|', $names);
		}

		if ($type->isIntersection()) {
			return implode('&', $names);
		}

		throw new RuntimeException(sprintf('Could not parse type "%s"', $property));
	}

	/**
	 * Marks a schema as accepting null, in the shape the target version understands.
	 * OpenAPI 3.1 dropped the "nullable" keyword in favour of JSON Schema 2020-12.
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function applyNullable(array $schema, string $version): array
	{
		// Enum keyword lists all accepted values, including null
		if (isset($schema['enum']) && is_array($schema['enum']) && !in_array(null, $schema['enum'], true)) {
			$schema['enum'][] = null;
		}

		if (!$this->isVersion31($version)) {
			// "nullable" stays the first key — generated documents are compared as-is
			return array_merge(['nullable' => true], $schema);
		}

		// An empty array would serialize as [], which is not a valid Schema Object.
		// Listing every type is the array-representable equivalent of accepting anything.
		if ($schema === []) {
			return [
				'type' => ['null', 'boolean', 'object', 'array', 'number', 'string'],
			];
		}

		if (isset($schema['type'])) {
			$types = is_array($schema['type']) ? $schema['type'] : [$schema['type']];

			if (!in_array('null', $types, true)) {
				$types[] = 'null';
			}

			// array_merge keeps "type" in its original position
			return array_merge($schema, ['type' => $types]);
		}

		foreach (['oneOf', 'anyOf'] as $combination) {
			if (isset($schema[$combination])) {
				$schema[$combination][] = ['type' => 'null'];

				return $schema;
			}
		}

		// Defensive: a schema without "type" and without a union of its own, which today
		// means allOf. Adding null into allOf would make it unsatisfiable, so it is wrapped.
		return ['anyOf' => [$schema, ['type' => 'null']]];
	}

	private function isVersion31(string $version): bool
	{
		return Schema::isVersion31($version);
	}

}
