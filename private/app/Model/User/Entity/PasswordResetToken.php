<?php

declare(strict_types=1);

namespace App\Model\User\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/** Only a hash is stored, so a database leak does not reveal usable links. */
#[ORM\Entity]
class PasswordResetToken
{
	#[ORM\Id]
	#[ORM\Column(type: 'integer')]
	#[ORM\GeneratedValue]
	public int $id;

	#[ORM\ManyToOne(targetEntity: User::class)]
	#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
	public User $user;

	#[ORM\Column(type: 'string', length: 64, unique: true)]
	public string $tokenHash;

	#[ORM\Column(type: 'datetime_immutable')]
	public DateTimeImmutable $createdAt;

	public function __construct(User $user, string $tokenHash)
	{
		$this->user = $user;
		$this->tokenHash = $tokenHash;
		$this->createdAt = new DateTimeImmutable();
	}
}
