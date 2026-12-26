<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

class RecursiveEntity
{

	public ?self $parent = null;

	/** @var RecursiveEntity[]|null */
	public ?array $children = null;

	public RecursiveChildEntity|string $child;

}
