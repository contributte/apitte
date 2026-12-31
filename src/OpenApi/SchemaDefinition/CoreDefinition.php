<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition;

use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointParameter;
use Apitte\Core\Schema\EndpointRequestBody;
use Apitte\Core\Schema\EndpointResponse;
use Apitte\Core\Schema\Schema as ApiSchema;
use Apitte\OpenApi\SchemaDefinition\Entity\IEntityAdapter;
use Apitte\OpenApi\SchemaType\BaseSchemaType;
use Apitte\OpenApi\SchemaType\ISchemaType;
use Contributte\OpenApi\Utils\Helpers;

class CoreDefinition implements IVersionAwareDefinition
{

	private readonly ISchemaType $schemaType;

	private string $version = BaseDefinition::DEFAULT_VERSION;

	public function __construct(
		protected ApiSchema $schema,
		private readonly IEntityAdapter $entityAdapter,
		?ISchemaType $schemaType = null,
	)
	{
		$this->schemaType = $schemaType ?? new BaseSchemaType();
	}

	public function setVersion(string $version): void
	{
		$this->version = $version;
	}

	/**
	 * @return mixed[]
	 */
	public function load(): array
	{
		$data = ['paths' => []];
		$controllers = [];

		foreach ($this->getEndpoints() as $endpoint) {
			foreach ($endpoint->getMethods() as $method) {
				$data['paths'][(string) $endpoint->getMask()][strtolower($method)] = $this->createOperation($endpoint);
			}

			// Definition of controller is the same for all its endpoints, so it must be merged only once (lists would be duplicated)
			$controller = $endpoint->getOpenApi()['controller'] ?? [];
			$key = serialize($controller);
			unset($controllers[$key]);
			$controllers[$key] = $controller;
		}

		foreach ($controllers as $controller) {
			$data = Helpers::merge($controller, $data);
		}

		return $data;
	}

	/**
	 * @return mixed[]
	 */
	protected function createOperation(Endpoint $endpoint): array
	{
		$operation = [];

		// Tags
		$tags = $this->getOperationTags($endpoint);

		if ($tags !== []) {
			$operation['tags'] = array_keys($tags);
		}

		// Parameters
		foreach ($endpoint->getParameters() as $endpointParam) {
			$operation['parameters'][] = $this->createParameter($endpointParam);
		}

		$requestBody = $endpoint->getRequestBody();

		if ($requestBody !== null) {
			$operation['requestBody'] = $this->createRequestBody($requestBody);
		}

		$operation['responses'] = $this->createResponses($endpoint);

		// TODO deprecated
		// $operation->setDeprecated(false);

		return Helpers::merge($endpoint->getOpenApi()['method'] ?? [], $operation);
	}

	/**
	 * @return mixed[]
	 */
	protected function createRequestBody(EndpointRequestBody $requestBody): array
	{
		$requestBodyData = ['content' => []];

		if ($requestBody->isRequired()) {
			$requestBodyData['required'] = true;
		}

		$description = $requestBody->getDescription();

		if ($description !== null) {
			$requestBodyData['description'] = $description;
		}

		$entity = $requestBody->getEntity();

		if ($entity !== null) {
			$requestBodyData['content'] = [
				// TODO resolve content types
				'application/json' =>
					[
						'schema' => $this->entityAdapter->getMetadata($entity, $this->version),
					],
			];
		}

		return $requestBodyData;
	}

	/**
	 * @return mixed[]
	 */
	protected function createResponses(Endpoint $endpoint): array
	{
		$responses = [];

		foreach ($endpoint->getResponses() as $response) {
			$responses[$response->getCode()] = $this->createResponse($response);
		}

		return $responses;
	}

	/**
	 * @return mixed[]
	 */
	protected function createResponse(EndpointResponse $response): array
	{
		$responseData = [
			'description' => $response->getDescription(),
		];

		$entity = $response->getEntity();

		if ($entity !== null) {
			$responseData['content'] = [
				// TODO resolve content types
				'application/json' =>
					[
						'schema' => $this->entityAdapter->getMetadata($entity, $this->version),
					],
			];
		}

		return $responseData;
	}

	/**
	 * @return mixed[]
	 */
	protected function createParameter(EndpointParameter $endpointParameter): array
	{
		$parameter = [
			'name' => $endpointParameter->getName(),
			'in' => $endpointParameter->getIn(),
		];

		$parameterDescription = $endpointParameter->getDescription();

		if ($parameterDescription !== null) {
			$parameter['description'] = $parameterDescription;
		}

		$parameter['required'] = $endpointParameter->isRequired();
		$parameter['schema'] = $this->schemaType->createSchema($endpointParameter)->toArray();

		$enum = $endpointParameter->getEnum();

		if ($enum !== null && $enum !== []) {
			$parameter['schema']['enum'] = $enum;
		}

		// $param->setAllowEmptyValue($endpointParam->isAllowEmpty());
		// $param->setDeprecated($endpointParam->isDeprecated());
		// TODO types should be bool but now are strings
		// TODO schema

		return $parameter;
	}

	/**
	 * @return Endpoint[]
	 */
	protected function getEndpoints(): array
	{
		return $this->schema->getEndpoints();
	}

	/**
	 * @return string[]
	 */
	protected function getOperationTags(Endpoint $endpoint): array
	{
		$tags = $endpoint->getTags();
		unset($tags[Endpoint::TAG_ID]);

		return $tags;
	}

}
