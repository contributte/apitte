<?php declare(strict_types = 1);

namespace Apitte\Core\Router;

use Apitte\Core\Exception\Api\MethodNotAllowedException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointParameter;
use Apitte\Core\Schema\Schema;
use Apitte\Core\Utils\Helpers;
use Apitte\Core\Utils\Regex;

class SimpleRouter implements IRouter
{

	public function __construct(
		private readonly Schema $schema,
	)
	{
	}

	public function match(ApiRequest $request): ?ApiRequest
	{
		$endpoints = $this->schema->getEndpoints();

		$exception = null;
		$headFallback = null;
		$allowedMethods = [];

		// Iterate over all endpoints
		foreach ($endpoints as $endpoint) {
			$matched = null;

			try {
				$matched = $this->matchEndpoint($endpoint, $request);
			} catch (MethodNotAllowedException $exception) {
				// Don't throw exception unless we know there is no endpoint with same mask which support requested http method
				$allowedMethods = array_merge($allowedMethods, $exception->getAllowedMethods());
			}

			// Skip if endpoint is not matched
			if ($matched === null) {
				continue;
			}

			// If matched is not null, returns given ServerRequestInterface
			// with all parsed arguments and data,
			// also append given Endpoint
			$matched = $matched
				->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint);

			// HEAD is handled by GET endpoint only if there is no endpoint which supports HEAD itself
			if (!$endpoint->hasMethod($request->getMethod())) {
				$headFallback ??= $matched;

				continue;
			}

			return $matched;
		}

		if ($headFallback !== null) {
			return $headFallback;
		}

		if ($exception !== null) {
			throw $exception->withAllowedMethods(array_values(array_unique($allowedMethods)));
		}

		return null;
	}

	protected function matchEndpoint(Endpoint $endpoint, ApiRequest $request): ?ApiRequest
	{
		// Try match given URL (path) by build pattern
		$request = $this->compareUrl($endpoint, $request);

		// Skip unsupported HTTP method
		if ($request !== null && !$endpoint->hasMethod($request->getMethod())) {
			// HEAD is allowed wherever GET is (RFC 9110, section 9.3.2)
			if ($request->getMethod() === Endpoint::METHOD_HEAD && $endpoint->hasMethod(Endpoint::METHOD_GET)) {
				return $request;
			}

			$allowedMethods = $endpoint->getMethods();

			if (in_array(Endpoint::METHOD_GET, $allowedMethods, true) && !in_array(Endpoint::METHOD_HEAD, $allowedMethods, true)) {
				$allowedMethods[] = Endpoint::METHOD_HEAD;
			}

			throw (new MethodNotAllowedException(sprintf('Method "%s" is not allowed for endpoint "%s".', $request->getMethod(), $endpoint->getMask())))
				->withAllowedMethods(array_values($allowedMethods));
		}

		return $request;
	}

	protected function compareUrl(Endpoint $endpoint, ApiRequest $request): ?ApiRequest
	{
		// Parse url from request
		$url = $request->getUri()->getPath();

		// Url has always slash at the beginning
		// and no trailing slash at the end
		$url = '/' . trim($url, '/');

		// Try to match against the pattern
		$match = Regex::match($url, $endpoint->getPattern());

		// Skip if there's no match
		if ($match === null) {
			return null;
		}

		$parameters = [];

		// Fill path parameters with matched variables
		foreach ($endpoint->getParametersByIn(EndpointParameter::IN_PATH) as $param) {
			$name = $param->getName();
			// Path is matched in encoded form, so encoded slash (%2F) does not split path segments
			$value = rawurldecode($match[Helpers::patternGroupName($name)]);

			// Value which is not valid UTF-8 (e.g. %FF) cannot be processed further (e.g. encoded to JSON)
			if (preg_match('##u', $value) !== 1) {
				return null;
			}

			$parameters[$name] = $value;
		}

		// Fill query parameters with query params
		$queryParams = $request->getQueryParams();

		foreach ($endpoint->getParametersByIn(EndpointParameter::IN_QUERY) as $param) {
			$name = $param->getName();
			$parameters[$name] = $queryParams[$name] ?? null;
		}

		// Set attributes to request
		return $request
			->withAttribute(RequestAttributes::ATTR_ROUTER, $match)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, $parameters);
	}

}
