<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers;

use Apitte\Core\Annotation\Controller\Method;
use Apitte\Core\Annotation\Controller\Path;
use Missing\ClassAttribute;
use Missing\MethodAttribute;
use Override;
use Stringable;

#[Path('/unrelated')]
#[InternalTag]
#[UnusableAttribute]
#[ClassAttribute]
final class UnrelatedAttributesController extends ApiV1Controller implements Stringable
{

	#[Path('/')]
	#[Method('GET')]
	#[InternalTag]
	#[MethodAttribute]
	public function index(): void
	{
		// Tests
	}

	#[UnusableAttribute]
	#[Override]
	public function __toString(): string
	{
		return self::class;
	}

}
