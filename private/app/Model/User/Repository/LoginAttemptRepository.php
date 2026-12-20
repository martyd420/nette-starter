<?php

declare(strict_types=1);

namespace App\Model\User\Repository;

use App\Model\User\Entity\LoginAttempt;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

class LoginAttemptRepository
{
	public function __construct(
		private EntityManagerInterface $entityManager,
	) {
	}

	public function countSince(DateTimeImmutable $since, string $ipAddress, ?string $email = null): int
	{
		$qb = $this->entityManager->createQueryBuilder()
			->select('COUNT(a.id)')
			->from(LoginAttempt::class, 'a')
			->where('a.createdAt >= :since')
			->andWhere('a.ipAddress = :ipAddress')
			->setParameter('since', $since)
			->setParameter('ipAddress', $ipAddress);

		if ($email !== null) {
			$qb->andWhere('a.email = :email')->setParameter('email', $email);
		}

		return (int) $qb->getQuery()->getSingleScalarResult();
	}

	public function save(LoginAttempt $attempt): void
	{
		$this->entityManager->persist($attempt);
		$this->entityManager->flush();
	}

	public function deleteFor(string $ipAddress, string $email): void
	{
		$this->entityManager->createQueryBuilder()
			->delete(LoginAttempt::class, 'a')
			->where('a.ipAddress = :ipAddress')
			->andWhere('a.email = :email')
			->setParameter('ipAddress', $ipAddress)
			->setParameter('email', $email)
			->getQuery()
			->execute();
	}

	public function deleteOlderThan(DateTimeImmutable $date): void
	{
		$this->entityManager->createQueryBuilder()
			->delete(LoginAttempt::class, 'a')
			->where('a.createdAt < :date')
			->setParameter('date', $date)
			->getQuery()
			->execute();
	}
}
