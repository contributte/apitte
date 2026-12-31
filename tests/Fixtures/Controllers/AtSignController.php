<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers;

use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\OpenApi;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\RequestParameter;
use Apitte\Core\Annotation\Controller\Response;
use Apitte\Core\Annotation\Controller\Tag;

#[Path('/at-sign')]
final class AtSignController extends ApiV1Controller
{

	#[Path('/{id}')]
	#[Method('GET')]
	#[Tag('single', '@internal')]
	#[Tag('double', '@@all')]
	#[Tag('sign', '@')]
	#[Response(description: '@stdClass::Foo', code: '200')]
	#[RequestParameter('id', 'string', description: '@id')]
	#[RequestParameter('sort', 'string', in: 'query', enum: ['@asc', 'desc@', '@@random'])]
	#[OpenApi('{description: "@foo", x-owner: {name: "@team", mail: api@example.com}}')]
	public function index(): void
	{
		// Tests
	}

}
