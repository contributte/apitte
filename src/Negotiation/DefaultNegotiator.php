<?php declare(strict_types = 1);

namespace Apitte\Negotiation;

use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Schema\EndpointNegotiation;

class DefaultNegotiator extends AbstractTransformerNegotiator
{

	protected function accepts(ApiRequest $request, EndpointNegotiation $negotiation): bool
	{
		return $negotiation->isDefault();
	}

}
