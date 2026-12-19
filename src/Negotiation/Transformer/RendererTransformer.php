<?php declare(strict_types = 1);

namespace Apitte\Negotiation\Transformer;

use Apitte\Core\Exception\ApiException;
use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Nette\DI\Container;

class RendererTransformer extends AbstractTransformer
{

	public function __construct(
		protected Container $container,
	)
	{
	}

	/**
	 * Encode given data for response
	 *
	 * @param mixed[] $context
	 */
	public function transform(ApiRequest $request, ApiResponse $response, array $context = []): ApiResponse
	{
		// Return immediately if context hasn't defined renderer
		if (!isset($context['renderer']))

		return $response;

		// Fetch service
		// @phpstan-ignore-next-line
		$service = $this->container->getByType($context['renderer'], false);

		if (!$service) {
			throw new InvalidStateException(sprintf('Renderer "%s" is not registered in container', $context['renderer']));
		}

		if (!is_callable($service)) {
			throw new InvalidStateException(sprintf('Renderer "%s" must implement __invoke() method', $context['renderer']));
		}

		$rendered = $service($request, $response, $context);

		// Keep status code of exception, if renderer has not changed the status code
		$exception = $context['exception'] ?? null;

		if (
			$exception instanceof ApiException
			&& $rendered->getStatusCode() === $response->getStatusCode()
			&& $exception->getCode() >= 400
			&& $exception->getCode() < 600
		) {
			$rendered = $rendered->withStatus($exception->getCode());
		}

		return $rendered;
	}

}
