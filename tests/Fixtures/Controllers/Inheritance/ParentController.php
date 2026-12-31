<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers\Inheritance;

use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\Path;
use Apitte\Core\Annotation\Controller\Tag;
use Tests\Fixtures\Controllers\ApiV1Controller;

#[Path('/parent')]
#[Tag('Parent')]
class ParentController extends ApiV1Controller
{

	#[Path('/')]
	#[Method('GET')]
	public function index(): void
	{
		// Tests
	}

}
