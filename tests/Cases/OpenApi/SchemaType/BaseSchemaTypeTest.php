<?php declare(strict_types = 1);

namespace Tests\Cases\OpenApi\SchemaType;

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Schema\EndpointParameter;
use Apitte\OpenApi\SchemaType\BaseSchemaType;
use Apitte\OpenApi\SchemaType\ISchemaType;
use Contributte\OpenApi\Schema\Schema;
use Tester\Assert;
use Tester\TestCase;

final class BaseSchemaTypeTest extends TestCase
{

	private ISchemaType $baseSchemaType;

	public function testString(): void
	{
		$endpointParameter = new EndpointParameter('foo', EndpointParameter::TYPE_STRING);

		$scalarSchema = $this->baseSchemaType->createSchema($endpointParameter);

		Assert::type(Schema::class, $scalarSchema);
		Assert::same(
			[
				'type' => 'string',
			],
			$scalarSchema->toArray()
		);
	}

	public function testInteger(): void
	{
		$endpointParameter = new EndpointParameter('foo', EndpointParameter::TYPE_INTEGER);

		$scalarSchema = $this->baseSchemaType->createSchema($endpointParameter);

		Assert::type(Schema::class, $scalarSchema);
		Assert::same(
			[
				'type' => 'integer',
			],
			$scalarSchema->toArray()
		);
	}

	public function testFloat(): void
	{
		$endpointParameter = new EndpointParameter('foo', EndpointParameter::TYPE_FLOAT);

		$scalarSchema = $this->baseSchemaType->createSchema($endpointParameter);

		Assert::type(Schema::class, $scalarSchema);
		Assert::same(
			[
				'type' => 'number',
			],
			$scalarSchema->toArray()
		);
	}

	public function testBoolean(): void
	{
		$endpointParameter = new EndpointParameter('foo', EndpointParameter::TYPE_BOOLEAN);

		$scalarSchema = $this->baseSchemaType->createSchema($endpointParameter);

		Assert::type(Schema::class, $scalarSchema);
		Assert::same(
			[
				'type' => 'boolean',
			],
			$scalarSchema->toArray()
		);
	}

	public function testDatetime(): void
	{
		$endpointParameter = new EndpointParameter('foo', EndpointParameter::TYPE_DATETIME);

		$scalarSchema = $this->baseSchemaType->createSchema($endpointParameter);

		Assert::type(Schema::class, $scalarSchema);
		Assert::same(
			[
				'type' => 'string',
				'format' => 'date-time',
			],
			$scalarSchema->toArray()
		);
	}

	/**
	 * @param mixed[]|null $values
	 * @dataProvider provideEnums
	 */
	public function testEnum(?array $values, string $type): void
	{
		$endpointParameter = new EndpointParameter('foo', EndpointParameter::TYPE_ENUM);
		$endpointParameter->setEnum($values);

		Assert::same(['type' => $type], $this->baseSchemaType->createSchema($endpointParameter)->toArray());
	}

	/**
	 * @return array<string, array{mixed[]|null, string}>
	 */
	public function provideEnums(): array
	{
		return [
			'integers' => [[1, 2, 3], 'integer'],
			'single integer' => [[0], 'integer'],
			'strings' => [['asc', 'desc'], 'string'],
			'numeric strings' => [['1', '2'], 'string'],
			'mixed' => [[1, 'all'], 'string'],
			'mixed starting with string' => [['all', 1], 'string'],
			'empty' => [[], 'string'],
			'not set' => [null, 'string'],
		];
	}

	public function testUnknownTypeFallsBackToString(): void
	{
		// CoreMappingPlugin allows configuring custom parameter types, which pass
		// validation but have no schema mapping of their own.
		$endpointParameter = new EndpointParameter('foo', 'uuid');

		$scalarSchema = $this->baseSchemaType->createSchema($endpointParameter);

		Assert::type(Schema::class, $scalarSchema);
		Assert::same(
			[
				'type' => 'string',
			],
			$scalarSchema->toArray()
		);
	}

	protected function setUp(): void
	{
		$this->baseSchemaType = new BaseSchemaType();
	}

}

(new BaseSchemaTypeTest())->run();
