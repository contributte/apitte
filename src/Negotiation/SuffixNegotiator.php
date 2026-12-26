<?php declare(strict_types = 1);

namespace Apitte\Negotiation;

use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Schema\EndpointNegotiation;

class SuffixNegotiator extends AbstractTransformerNegotiator
{

	protected function accepts(ApiRequest $request, EndpointNegotiation $negotiation): bool
	{
		// Match by suffix (.json)
		return str_ends_with($request->getUri()->getPath(), '.' . ltrim($negotiation->getSuffix(), '.'));
	}

}
