<?php declare(strict_types = 1);

namespace Apitte\Negotiation;

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Schema\EndpointNegotiation;
use Apitte\Negotiation\Transformer\ITransformer;

abstract class AbstractTransformerNegotiator implements INegotiator
{

	/** @var array<string, ITransformer> */
	private array $transformers = [];

	/**
	 * @param array<string, ITransformer> $transformers
	 */
	public function __construct(array $transformers)
	{
		foreach ($transformers as $suffix => $transformer) {
			$this->addTransformer($suffix, $transformer);
		}
	}

	/**
	 * @param mixed[] $context
	 */
	public function negotiate(ApiRequest $request, ApiResponse $response, array $context = []): ?ApiResponse
	{
		if ($this->transformers === []) {
			throw new InvalidStateException('Please add at least one transformer');
		}

		// Early return if there's no endpoint
		$endpoint = $response->getEndpoint();

		if ($endpoint === null) {
			return null;
		}

		foreach ($endpoint->getNegotiations() as $negotiation) {
			if ($this->accepts($request, $negotiation)) {
				return $this->transform($negotiation, $request, $response, $context);
			}
		}

		return null;
	}

	abstract protected function accepts(ApiRequest $request, EndpointNegotiation $negotiation): bool;

	private function addTransformer(string $suffix, ITransformer $transformer): void
	{
		$this->transformers[$suffix] = $transformer;
	}

	/**
	 * @param mixed[] $context
	 */
	private function transform(EndpointNegotiation $negotiation, ApiRequest $request, ApiResponse $response, array $context): ApiResponse
	{
		// Normalize suffix for transformer
		$transformer = ltrim($negotiation->getSuffix(), '.');

		// If callback is defined -> process to callback transformer
		if ($negotiation->getRenderer() !== null) {
			$transformer = INegotiator::RENDERER;
			$context['renderer'] = $negotiation->getRenderer();
		}

		if (!isset($this->transformers[$transformer])) {
			throw new InvalidStateException(sprintf('Transformer "%s" not registered', $transformer));
		}

		return $this->transformers[$transformer]->transform($request, $response, $context);
	}

}
