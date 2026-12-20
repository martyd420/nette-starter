<?php

declare(strict_types=1);

namespace App\Model\User\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/** A failed sign-in, kept only as long as it counts towards the limit. */
#[ORM\Entity]
#[ORM\Index(columns: ['ip_address', 'created_at'])]
class LoginAttempt
{
	#[ORM\Id]
	#[ORM\Column(type: 'integer')]
	#[ORM\GeneratedValue]
	public int $id;

	#[ORM\Column(type: 'string')]
	public string $email;

	#[ORM\Column(type: 'string', length: 45)]
	public string $ipAddress;

	#[ORM\Column(type: 'datetime_immutable')]
	public DateTimeImmutable $createdAt;

	public function __construct(string $email, string $ipAddress)
	{
		$this->email = $email;
		$this->ipAddress = $ipAddress;
		$this->createdAt = new DateTimeImmutable();
	}
}
