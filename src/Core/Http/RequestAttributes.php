<?php declare(strict_types = 1);

namespace Apitte\Core\Http;

interface RequestAttributes
{

	public const string ATTR_ENDPOINT = 'apitte.core.endpoint';
	public const string ATTR_ROUTER = 'apitte.core.router';
	public const string ATTR_PARAMETERS = 'apitte.core.parameters';
	public const string ATTR_REQUEST_ENTITY = 'apitte.core.request.entity';
	public const string ATTR_RESPONSE_ENTITY = 'apitte.core.response.entity';

}
