<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Resolves whether the validator cascades into objects of properties (Valid or Cascade)
 */
class CascadeResolver
{

	public function __construct(
		private readonly ValidationGroups $groups = new ValidationGroups(),
	)
	{
	}

	/**
	 * @param ReflectionClass<object> $class Class of the validated object
	 */
	public function isCascaded(ReflectionProperty $property, ReflectionClass $class): bool
	{
		foreach ($property->getAttributes(Assert\Valid::class) as $attribute) {
			$valid = $attribute->newInstance();

			// Valid without groups cascades in every group
			if ($valid->groups === null || $this->groups->includes($valid)) {
				return true;
			}
		}

		foreach ($class->getAttributes(Assert\Cascade::class) as $attribute) {
			$cascade = $attribute->newInstance();

			// Excluded properties are the keys
			if (!isset($cascade->exclude[$property->getName()]) && $this->canCascade($property->getType())) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Mirrors Symfony ClassMetadata::canCascade(), Cascade adds Valid only to properties of these native types
	 */
	private function canCascade(?ReflectionType $type): bool
	{
		if ($type instanceof ReflectionIntersectionType) {
			foreach ($type->getTypes() as $nestedType) {
				if ($this->canCascade($nestedType)) {
					return true;
				}
			}

			return false;
		}

		if ($type instanceof ReflectionUnionType) {
			foreach ($type->getTypes() as $nestedType) {
				if (!$this->canCascade($nestedType)) {
					return false;
				}
			}

			return true;
		}

		return $type instanceof ReflectionNamedType
			&& (in_array($type->getName(), ['array', 'null'], true) || class_exists($type->getName()));
	}

}
