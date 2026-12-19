<?php declare(strict_types = 1);

namespace Apitte\Core\Mapping;

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Mapping\Request\IRequestEntity;
use Apitte\Core\Mapping\Validator\IEntityValidator;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointRequestBody;

class RequestEntityMapping
{

	protected ?IEntityValidator $validator = null;

	public function setValidator(?IEntityValidator $validator): void
	{
		$this->validator = $validator;
	}

	public function map(ApiRequest $request, ApiResponse $response): ApiRequest
	{
		/** @var Endpoint|null $endpoint */
		$endpoint = $request->getAttribute(RequestAttributes::ATTR_ENDPOINT);

		// Validate that we have an endpoint
		if ($endpoint === null) {
			throw new InvalidStateException(sprintf('Attribute "%s" is required', RequestAttributes::ATTR_ENDPOINT));
		}

		$requestBody = $endpoint->getRequestBody();

		// If there's no request mapper, then skip it
		if ($requestBody === null) {
			return $request;
		}

		// Create entity
		$entity = $this->createEntity($requestBody, $request);

		if ($entity !== null) {
			$request = $request->withAttribute(RequestAttributes::ATTR_REQUEST_ENTITY, $entity);
		}

		return $request;
	}

	protected function createEntity(EndpointRequestBody $requestBody, ApiRequest $request): object|null
	{
		$entityClass = $requestBody->getEntity();

		if ($entityClass === null) {
			return null;
		}

		// Optional request body may be omitted
		if (!$requestBody->isRequired() && in_array($request->getMethod(), [Endpoint::METHOD_POST, Endpoint::METHOD_PUT, Endpoint::METHOD_PATCH], true) && $this->isBodyEmpty($request)) {
			return null;
		}

		$entity = new $entityClass();

		// Allow modify entity in extended class
		$entity = $this->modify($entity, $request);

		if ($entity === null) {
			return null;
		}

		// Try to validate entity only if its enabled
		if ($requestBody->isValidation()) {
			$this->validate($entity);
		}

		return $entity;
	}

	protected function isBodyEmpty(ApiRequest $request): bool
	{
		// Size of stream is not always known (e.g. php://input)
		return ($request->getBody()->getSize() ?? strlen($request->getContentsCopy())) === 0;
	}

	protected function modify(object $entity, ApiRequest $request): object|null
	{
		if ($entity instanceof IRequestEntity) {
			return $entity->fromRequest($request);
		}

		return $entity;
	}

	/**
	 * @phpcsSuppress SlevomatCodingStandard.TypeHints.TypeHintDeclaration.MissingParameterTypeHint
	 */
	protected function validate(object $entity): void
	{
		if ($this->validator === null) {
			return;
		}

		$this->validator->validate($entity);
	}

}
