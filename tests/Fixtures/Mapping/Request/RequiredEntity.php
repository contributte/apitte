<?php declare(strict_types = 1);

namespace Tests\Fixtures\Mapping\Request;

use Apitte\Core\Mapping\Request\BasicEntity;

class RequiredEntity extends BasicEntity
{

	/** @required */
	public string $title;

}
