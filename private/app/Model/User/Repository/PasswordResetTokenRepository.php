<?php

declare(strict_types=1);

namespace App\Model\User\Repository;

use App\Model\User\Entity\PasswordResetToken;
use App\Model\User\Entity\User;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

class PasswordResetTokenRepository
{
	public function __construct(
		private EntityManagerInterface $entityManager,
	) {
	}

	public function findByHash(string $tokenHash, DateTimeImmutable $createdSince): ?PasswordResetToken
	{
		$token = $this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['tokenHash' => $tokenHash]);

		return $token !== null && $token->createdAt >= $createdSince ? $token : null;
	}

	public function existsForUser(User $user, DateTimeImmutable $createdSince): bool
	{
		return (int) $this->entityManager->createQueryBuilder()
			->select('COUNT(t.id)')
			->from(PasswordResetToken::class, 't')
			->where('t.user = :user')
			->andWhere('t.createdAt >= :since')
			->setParameter('user', $user)
			->setParameter('since', $createdSince)
			->getQuery()
			->getSingleScalarResult() > 0;
	}

	public function save(PasswordResetToken $token): void
	{
		$this->entityManager->persist($token);
		$this->entityManager->flush();
	}

	/** @return int the number of deleted tokens */
	public function deleteForUser(User $user): int
	{
		$count = $this->entityManager->createQueryBuilder()
			->delete(PasswordResetToken::class, 't')
			->where('t.user = :user')
			->setParameter('user', $user)
			->getQuery()
			->execute();

		return is_int($count) ? $count : 0;
	}
}
