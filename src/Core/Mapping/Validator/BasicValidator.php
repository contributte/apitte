<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping\Validator;

use Apitte\Core\Exception\Api\ValidationException;
use Apitte\Core\Mapping\Request\BasicEntity;
use ReflectionObject;

class BasicValidator implements IEntityValidator
{

	/**
	 * @throws ValidationException
	 * @phpcsSuppress SlevomatCodingStandard.TypeHints.TypeHintDeclaration.MissingParameterTypeHint
	 */
	public function validate(object $entity): void
	{
		// Only BasicEntity implements required method for
		// handling properties, etc...
		if (!($entity instanceof BasicEntity)) {
			return;
		}

		$violations = $this->validateProperties($entity);

		if ($violations !== []) {

			$fields = array_map(
				static fn ($messages) => count($messages) > 1 ? $messages : $messages[0],
				$violations,
			);

			throw ValidationException::create()
				->withFields($fields);
		}
	}

	/**
	 * @param BasicEntity<int|string, mixed> $entity
	 * @return string[][]
	 */
	protected function validateProperties(BasicEntity $entity): array
	{
		$violations = [];
		$properties = $entity->getProperties();
		$rf = new ReflectionObject($entity);

		foreach (array_keys($properties) as $propertyName) {
			$propertyRf = $rf->getProperty($propertyName);
			$doc = (string) $propertyRf->getDocComment();

			if (str_contains($doc, '@required')) {
				// Typed property without default value is not initialized, if it was not set
				$value = $propertyRf->isInitialized($entity) ? $propertyRf->getValue($entity) : null;

				if ($value === null) {
					$violations[$propertyName][] = 'This value should not be null.';
				}
			}
		}

		return $violations;
	}

}
