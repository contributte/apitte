<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

use Symfony\Component\Validator\Constraints as Assert;

class NestedConstrainedEntity
{

	public ConstrainedAddress $address;

	#[Assert\Valid]
	public ConstrainedAddress $validAddress;

	/** @var ConstrainedAddress[] */
	#[Assert\Valid]
	public array $validAddresses;

	#[Assert\Valid(groups: ['strict'])]
	public ConstrainedAddress $strictAddress;

	/**
	 * The validator does not cascade into this object, so neither into its valid address
	 */
	public UnvalidatedConstrainedEntity $unvalidated;

}
