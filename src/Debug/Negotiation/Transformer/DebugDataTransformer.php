<?php declare(strict_types = 1);

namespace Apitte\Debug\Negotiation\Transformer;

use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Transformer\AbstractTransformer;
use GuzzleHttp\Psr7\Utils;
use Override;
use Tracy\Debugger;

class DebugDataTransformer extends AbstractTransformer
{

	use TDump;

	public function __construct(
		private readonly int $maxDepth = 10,
		private readonly int $maxLength = 1500,
	)
	{
	}

	/**
	 * @param mixed[] $context
	 */
	#[Override]
	public function transform(ApiRequest $request, ApiResponse $response, array $context = []): ApiResponse
	{
		$tmp = clone $response;

		if (isset($context['exception'])) {
			// Handle and display exception
			Debugger::exceptionHandler($context['exception']);
			exit;
		}

		$response = $response->withHeader('Content-Type', 'text/html')
			->withBody(Utils::streamFor())
			->withStatus(599);

		$response->getBody()->write($this->dump($tmp->getEntity()));

		return $response;
	}

}
