<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

use Symfony\Component\Validator\Constraints as Assert;

#[Assert\Cascade(exclude: ['excluded'])]
class CascadedConstrainedEntity
{

	public ConstrainedAddress $address;

	public ConstrainedAddress $excluded;

	/**
	 * Cascade adds Valid only to properties with a native class or array type
	 *
	 * @var ConstrainedAddress
	 */
	public $untyped;

	public ConstrainedAddress|string $union;

}
