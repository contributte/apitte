<?php declare(strict_types = 1);

namespace Tests\Cases\OpenApi\Cases\SchemaDefinition\Entity;

use Apitte\OpenApi\SchemaDefinition\Entity\ConstraintSchemaMapper;
use ReflectionClass;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Tester\Assert as TesterAssert;
use Tester\TestCase;
use Tests\Fixtures\ResponseEntity\PureEnum;
use Tests\Fixtures\ResponseEntity\StringBackedEnum;

require_once __DIR__ . '/../../../../bootstrap.php';

final class ConstraintSchemaMapperTest extends TestCase
{

	public function testIntlConstraints(): void
	{
		$mapper = new ConstraintSchemaMapper();

		$country = $this->createWithoutIntl(Assert\Country::class);
		TesterAssert::same(['pattern' => '^$|(?:^[A-Z]{2}$)'], $mapper->applyConstraint([], $country));

		$country->alpha3 = true;
		TesterAssert::same(['pattern' => '^$|(?:^[A-Z]{3}$)'], $mapper->applyConstraint([], $country));

		TesterAssert::same(['pattern' => '^$|(?:^[A-Z]{3}$)'], $mapper->applyConstraint([], $this->createWithoutIntl(Assert\Currency::class)));
	}

	public function testLimitsKeepStricterBound(): void
	{
		$mapper = new ConstraintSchemaMapper();

		$schema = $mapper->applyConstraint(['type' => 'integer'], new Assert\Positive());
		$schema = $mapper->applyConstraint($schema, new Assert\GreaterThanOrEqual(0));
		TesterAssert::same(['type' => 'integer', 'minimum' => 0, 'exclusiveMinimum' => true], $schema);

		$schema = $mapper->applyConstraint($schema, new Assert\GreaterThanOrEqual(5));
		TesterAssert::same(['type' => 'integer', 'minimum' => 5], $schema);

		$schema = $mapper->applyConstraint($schema, new Assert\Range(min: 1, max: 10));
		$schema = $mapper->applyConstraint($schema, new Assert\LessThan(10));
		TesterAssert::same(['type' => 'integer', 'minimum' => 5, 'maximum' => 10, 'exclusiveMaximum' => true], $schema);

		$mapper31 = new ConstraintSchemaMapper('3.1.0');
		$schema = $mapper31->applyConstraint(['type' => 'integer'], new Assert\Positive());
		$schema = $mapper31->applyConstraint($schema, new Assert\GreaterThanOrEqual(5));
		$schema = $mapper31->applyConstraint($schema, new Assert\GreaterThanOrEqual(3));
		TesterAssert::same(['type' => 'integer', 'exclusiveMinimum' => 0, 'minimum' => 5], $schema);
	}

	public function testLooseComparisons(): void
	{
		$mapper = new ConstraintSchemaMapper();

		TesterAssert::same(['type' => 'integer'], $mapper->applyConstraint(['type' => 'integer'], new Assert\EqualTo('1')));
		TesterAssert::same(['type' => 'string'], $mapper->applyConstraint(['type' => 'string'], new Assert\EqualTo('1')));
		TesterAssert::same(['type' => 'string', 'enum' => ['a']], $mapper->applyConstraint(['type' => 'string'], new Assert\EqualTo('a')));
		TesterAssert::same(['type' => 'integer', 'enum' => ['1']], $mapper->applyConstraint(['type' => 'integer'], new Assert\IdenticalTo('1')));

		TesterAssert::same(['type' => 'integer', 'enum' => [1]], $mapper->applyConstraint(['type' => 'integer'], new Assert\IsTrue()));
		TesterAssert::same(['type' => 'string', 'enum' => ['0']], $mapper->applyConstraint(['type' => 'string'], new Assert\IsFalse()));
		TesterAssert::same(['nullable' => true, 'type' => 'boolean', 'enum' => [false, null]], $mapper->applyConstraint(['nullable' => true, 'type' => 'boolean'], new Assert\IsFalse()));
		TesterAssert::same(['type' => 'number'], $mapper->applyConstraint(['type' => 'number'], new Assert\IsTrue()));
	}

	public function testNullableEnums(): void
	{
		$choice = new Assert\Choice(choices: ['a', 'b']);

		TesterAssert::same(
			['nullable' => true, 'type' => 'string', 'enum' => ['a', 'b', null]],
			(new ConstraintSchemaMapper())->applyConstraint(['nullable' => true, 'type' => 'string'], $choice),
		);
		TesterAssert::same(
			['type' => ['string', 'null'], 'enum' => ['a', 'b', null]],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint(['type' => ['string', 'null']], $choice),
		);
		TesterAssert::same(['type' => 'string', 'enum' => ['a', 'b']], (new ConstraintSchemaMapper())->applyConstraint(['type' => 'string'], $choice));

		// Untyped schemas (e.g. Collection fields) accept null
		TesterAssert::same(['enum' => ['a', 'b', null]], (new ConstraintSchemaMapper())->applyConstraint([], $choice));
	}

	public function testTypes(): void
	{
		$mapper = new ConstraintSchemaMapper();

		TesterAssert::same([], $mapper->applyConstraint([], new Assert\Type('numeric')));
		TesterAssert::same(['type' => 'integer', 'nullable' => true], $mapper->applyConstraint([], new Assert\Type('int')));
		TesterAssert::same(
			// Nullable has no effect without a type next to it
			['anyOf' => [['type' => 'array', 'nullable' => true], ['type' => 'object', 'nullable' => true]]],
			$mapper->applyConstraint([], new Assert\Type('array')),
		);
		TesterAssert::same(
			['anyOf' => [['type' => 'string'], ['type' => 'integer'], ['type' => 'null']]],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint([], new Assert\Type(['string', 'int'])),
		);
		TesterAssert::same(['type' => ['integer', 'null']], (new ConstraintSchemaMapper('3.1.0'))->applyConstraint([], new Assert\Type('int')));
	}

	public function testNormalizers(): void
	{
		$mapper = new ConstraintSchemaMapper();

		TesterAssert::same(
			['type' => 'string', 'minLength' => 2],
			$mapper->applyConstraint(['type' => 'string'], new Assert\Length(min: 2, max: 3, normalizer: 'trim')),
		);
		TesterAssert::same(
			['type' => 'string'],
			$mapper->applyConstraint(['type' => 'string'], new Assert\Regex(pattern: '/^a$/', normalizer: 'trim')),
		);
	}

	public function testNullableCollection(): void
	{
		$collection = new Assert\Collection(fields: ['a' => new Assert\Required()]);

		// Empty Schema Objects are serialized as JSON objects, they cannot be compared by identity
		TesterAssert::equal(
			['type' => ['object', 'null'], 'properties' => ['a' => (object) []], 'required' => ['a'], 'additionalProperties' => false],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint(['type' => ['array', 'null']], $collection),
		);
		TesterAssert::equal(
			['nullable' => true, 'type' => 'object', 'properties' => ['a' => (object) []], 'required' => ['a'], 'additionalProperties' => false],
			(new ConstraintSchemaMapper())->applyConstraint(['nullable' => true, 'type' => 'array'], $collection),
		);
	}

	public function testCollectionAcceptingArrays(): void
	{
		// Request bodies are decoded to PHP arrays, so [] is valid without required fields, ["x"] with an integer key
		$optional = new Assert\Collection(fields: ['a' => new Assert\Optional()]);
		$integerKeys = new Assert\Collection(fields: [0 => new Assert\Type('string')]);

		TesterAssert::equal(
			['type' => ['object', 'array', 'null'], 'properties' => ['a' => (object) []], 'additionalProperties' => false],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint(['type' => ['array', 'null']], $optional),
		);
		TesterAssert::equal(
			['nullable' => true, 'properties' => ['a' => (object) []], 'additionalProperties' => false],
			(new ConstraintSchemaMapper())->applyConstraint(['nullable' => true, 'type' => 'array'], $optional),
		);

		// Lists of properties would be serialized as JSON arrays
		TesterAssert::equal(
			['type' => ['object', 'array'], 'properties' => (object) [['type' => ['string', 'null']]], 'required' => ['0'], 'additionalProperties' => false],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint(['type' => 'array'], $integerKeys),
		);
		TesterAssert::same(
			'{"properties":{},"additionalProperties":false}',
			json_encode((new ConstraintSchemaMapper())->applyConstraint(['type' => 'array'], new Assert\Collection(fields: []))),
		);
	}

	public function testUntypedCollection(): void
	{
		$collection = new Assert\Collection(fields: ['a' => new Assert\NotBlank()]);

		// Collection skips null, which an untyped schema (e.g. array items) accepts
		TesterAssert::same(
			['type' => 'object', 'nullable' => true, 'properties' => ['a' => ['minLength' => 1]], 'required' => ['a'], 'additionalProperties' => false],
			(new ConstraintSchemaMapper())->applyConstraint([], $collection),
		);
		TesterAssert::same(
			['type' => ['object', 'null'], 'properties' => ['a' => ['minLength' => 1]], 'required' => ['a'], 'additionalProperties' => false],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint([], $collection),
		);
		TesterAssert::same(
			['type' => 'object', 'properties' => ['a' => ['minLength' => 1]], 'required' => ['a'], 'additionalProperties' => false],
			(new ConstraintSchemaMapper('3.1.0'))->applyConstraint(['type' => 'array'], $collection),
		);
	}

	public function testFormats(): void
	{
		$mapper = new ConstraintSchemaMapper();
		$string = ['type' => 'string'];

		// The strict mode requires egulias/email-validator in the constructor
		$strictEmail = new Assert\Email();
		$strictEmail->mode = Assert\Email::VALIDATION_MODE_STRICT;

		TesterAssert::same(['type' => 'string', 'format' => 'email'], $mapper->applyConstraint($string, $strictEmail));
		TesterAssert::same(['type' => 'string', 'format' => 'uuid'], $mapper->applyConstraint($string, new Assert\Uuid()));

		// Normalized values, other email modes (accepting e.g. a..b@example.com), URLs (accepting e.g. ?a[]=1 in queries),
		// alternate UUID formats and hostnames with a trailing dot cannot be described
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Email()));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Email(mode: Assert\Email::VALIDATION_MODE_HTML5)));
		$strictEmail->normalizer = 'trim';
		TesterAssert::same($string, $mapper->applyConstraint($string, $strictEmail));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Url()));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Uuid(normalizer: 'trim')));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Uuid(strict: false)));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Ip(normalizer: 'trim')));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\MacAddress(normalizer: 'trim')));
		TesterAssert::same($string, $mapper->applyConstraint($string, new Assert\Hostname()));

		// The value is uppercased before it is validated
		TesterAssert::same(
			['type' => 'string', 'pattern' => '^$|(?:^[A-Za-z]{2}[A-Za-z0-9]{9}[0-9]$)'],
			$mapper->applyConstraint($string, new Assert\Isin()),
		);
	}

	public function testArraysAndNumbers(): void
	{
		$mapper = new ConstraintSchemaMapper();

		// UniqueValidator compares strictly, [1, 1.0] or objects with differently ordered keys are unique
		TesterAssert::same(['type' => 'array'], $mapper->applyConstraint(['type' => 'array'], new Assert\Unique()));

		// Divisibility by floats is checked with a tolerance
		TesterAssert::same(['type' => 'integer', 'multipleOf' => 5], $mapper->applyConstraint(['type' => 'integer'], new Assert\DivisibleBy(5)));
		TesterAssert::same(['type' => 'number'], $mapper->applyConstraint(['type' => 'number'], new Assert\DivisibleBy(5)));
		TesterAssert::same(['type' => 'number'], $mapper->applyConstraint(['type' => 'number'], new Assert\DivisibleBy(0.1)));
	}

	public function testStricterLengthsAndCounts(): void
	{
		$mapper = new ConstraintSchemaMapper();

		$schema = $mapper->applyConstraint(['type' => 'string'], new Assert\Length(min: 2, max: 10));
		$schema = $mapper->applyConstraint($schema, new Assert\Length(min: 1, max: 20));
		$schema = $mapper->applyConstraint($schema, new Assert\NotBlank());
		TesterAssert::same(['type' => 'string', 'minLength' => 2, 'maxLength' => 10], $schema);

		$schema = $mapper->applyConstraint(['type' => 'array'], new Assert\Count(min: 3));
		$schema = $mapper->applyConstraint($schema, new Assert\Count(min: 1, max: 5));
		TesterAssert::same(['type' => 'array', 'minItems' => 3, 'maxItems' => 5], $schema);

		// Lengths counted in other charsets than UTF-8 cannot be described
		TesterAssert::same(['type' => 'string'], $mapper->applyConstraint(['type' => 'string'], new Assert\Length(min: 2, charset: 'ISO-8859-1')));
	}

	public function testUnlistableChoices(): void
	{
		// Enum cases cannot be serialized to JSON (pure enums) or differ from the JSON values (backed enums)
		TesterAssert::same(
			['type' => 'string'],
			(new ConstraintSchemaMapper())->applyConstraint(['type' => 'string'], new Assert\Choice(choices: [PureEnum::Alpha])),
		);
		TesterAssert::same(
			['type' => 'string'],
			(new ConstraintSchemaMapper())->applyConstraint(['type' => 'string'], new Assert\Choice(choices: [StringBackedEnum::Foo])),
		);
	}

	public function testNotIdenticalTo(): void
	{
		$mapper = new ConstraintSchemaMapper();

		TesterAssert::same(['type' => 'string', 'not' => ['enum' => ['a']]], $mapper->applyConstraint(['type' => 'string'], new Assert\NotIdenticalTo('a')));
		TesterAssert::same(['type' => 'boolean', 'not' => ['enum' => [false]]], $mapper->applyConstraint(['type' => 'boolean'], new Assert\NotIdenticalTo(false)));

		// 1.0 is not identical to 1, but equal to it (and even an integer) in JSON Schema
		TesterAssert::same(['type' => 'integer'], $mapper->applyConstraint(['type' => 'integer'], new Assert\NotIdenticalTo(1)));
		TesterAssert::same(['type' => 'number'], $mapper->applyConstraint(['type' => 'number'], new Assert\NotIdenticalTo(1)));
		TesterAssert::same(['type' => 'integer'], $mapper->applyConstraint(['type' => 'integer'], new Assert\NotIdenticalTo('1')));

		// Loosely equal values are rejected by the validator too
		TesterAssert::same(['type' => 'number', 'not' => ['enum' => [1]]], $mapper->applyConstraint(['type' => 'number'], new Assert\NotEqualTo(1)));
	}

	public function testNullableAnyOfIn30(): void
	{
		$mapper = new ConstraintSchemaMapper();

		// Nullable branches of anyOf accept null in OpenAPI 3.0
		TesterAssert::same(
			['anyOf' => [['type' => 'integer', 'nullable' => true], ['type' => 'string', 'nullable' => true]], 'enum' => [1, 'a', null]],
			$mapper->applyConstraint($mapper->applyConstraint([], new Assert\Type(['int', 'string'])), new Assert\Choice(choices: [1, 'a'])),
		);
	}

	public function testEmptyItems(): void
	{
		// An empty array would be serialized as a JSON array instead of an empty Schema Object
		TesterAssert::same(['type' => 'array'], (new ConstraintSchemaMapper())->applyConstraint(['type' => 'array'], new Assert\All([new Assert\NotNull()])));
	}

	public function testVersionWithoutPatch(): void
	{
		TesterAssert::same(
			['type' => ['integer', 'null'], 'exclusiveMinimum' => 0],
			(new ConstraintSchemaMapper('3.1'))->applyConstraint(['type' => ['integer', 'null']], new Assert\Positive()),
		);
	}

	public function testPatterns(): void
	{
		$mapper = new ConstraintSchemaMapper();

		TesterAssert::same(['type' => 'string'], $mapper->applyConstraint(['type' => 'string'], new Assert\Regex('/^[a-z]+$/i')));
		TesterAssert::same(['type' => 'string', 'pattern' => '^$|(?:^\\d+\\n?$)'], $mapper->applyConstraint(['type' => 'string'], new Assert\Regex('{^\\d+$}')));
		TesterAssert::same(
			['type' => 'string', 'pattern' => '^$|(?:^[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}$)'],
			$mapper->applyConstraint(['type' => 'string'], new Assert\Ulid()),
		);
		TesterAssert::same(
			['type' => 'string', 'pattern' => '^$|(?:^(?:[0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$|^[0-9A-Fa-f]{4}\.[0-9A-Fa-f]{4}\.[0-9A-Fa-f]{4}$)'],
			$mapper->applyConstraint(['type' => 'string'], new Assert\MacAddress()),
		);
		TesterAssert::same(
			['type' => 'string', 'pattern' => '^$|(?:^\d{4}-W\d{2}$)'],
			$mapper->applyConstraint(['type' => 'string'], new Assert\Week()),
		);
	}

	/**
	 * Validators skip empty strings, so patterns allow them unless other constraint rejects them
	 */
	public function testEmptyStrings(): void
	{
		$mapper = new ConstraintSchemaMapper();
		$string = ['type' => 'string'];
		$regex = new Assert\Regex('/^[a-z]+$/D');

		TesterAssert::same([...$string, 'pattern' => '^$|(?:^[a-z]+$)'], $mapper->applyConstraint($string, $regex));
		// The pattern matches an empty string itself
		TesterAssert::same([...$string, 'pattern' => '^[a-z]*$'], $mapper->applyConstraint($string, new Assert\Regex('/^[a-z]*$/D')));

		// Order of the constraints does not matter
		foreach ([[new Assert\NotBlank(), $regex], [$regex, new Assert\NotBlank()], [$regex, new Assert\Length(min: 1)]] as $constraints) {
			TesterAssert::same(
				[...$string, 'minLength' => 1, 'pattern' => '^[a-z]+$'],
				$mapper->applyConstraint($string, new Assert\Sequentially($constraints)),
			);
		}

		TesterAssert::same(
			[...$string, 'maxLength' => 5, 'pattern' => '^$|(?:^[a-z]+$)'],
			$mapper->applyConstraint($string, new Assert\Sequentially([$regex, new Assert\Length(max: 5)])),
		);
	}

	public function testChoiceCallback(): void
	{
		// The callback takes precedence over the listed choices
		TesterAssert::same(
			['type' => 'string'],
			(new ConstraintSchemaMapper())->applyConstraint(['type' => 'string'], new Assert\Choice(choices: ['a'], callback: static fn (): array => ['b'])),
		);
	}

	public function testAlternativesOfUnions(): void
	{
		$union = ['anyOf' => [['type' => 'string'], ['type' => 'integer']]];
		$mapper = new ConstraintSchemaMapper();

		// Types of the union are kept
		$schema = $mapper->applyConstraint($union, new Assert\Ip(version: Assert\Ip::ALL));
		TesterAssert::same([...$union, 'allOf' => [['anyOf' => [['format' => 'ipv4'], ['format' => 'ipv6']]]]], $schema);

		$schema = $mapper->applyConstraint($schema, new Assert\AtLeastOneOf([new Assert\Length(max: 1), new Assert\Length(min: 5)]));
		TesterAssert::same([
			...$union,
			'allOf' => [
				['anyOf' => [['format' => 'ipv4'], ['format' => 'ipv6']]],
				['anyOf' => [['maxLength' => 1], ['minLength' => 5]]],
			],
		], $schema);
	}

	/**
	 * Country and Currency constraints require symfony/intl in their constructors
	 *
	 * @template T of Constraint
	 * @param class-string<T> $class
	 * @return T
	 */
	private function createWithoutIntl(string $class): Constraint
	{
		$constraint = (new ReflectionClass($class))->newInstanceWithoutConstructor();
		$constraint->groups = [Constraint::DEFAULT_GROUP];

		return $constraint;
	}

}

(new ConstraintSchemaMapperTest())->run();
