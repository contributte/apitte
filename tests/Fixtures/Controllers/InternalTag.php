<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers;

use Apitte\Core\Annotation\Controller\Tag;
use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class InternalTag extends Tag
{

	public function __construct()
	{
		parent::__construct('access', 'internal');
	}

}
