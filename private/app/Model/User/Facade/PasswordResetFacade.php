<?php

declare(strict_types=1);

namespace App\Model\User\Facade;

use App\Model\User\Entity\PasswordResetToken;
use App\Model\User\Enum\UserStatus;
use App\Model\User\Exception\InvalidResetTokenException;
use App\Model\User\Repository\PasswordResetTokenRepository;
use App\Model\User\Repository\UserRepository;
use App\Model\User\Service\PasswordResetMailer;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use Tracy\ILogger;

class PasswordResetFacade
{
	private const Validity = '-1 hour';
	private const ResendInterval = '-2 minutes';

	public function __construct(
		private UserRepository $userRepository,
		private PasswordResetTokenRepository $tokenRepository,
		private UserProfileFacade $userProfileFacade,
		private PasswordResetMailer $mailer,
		private LoggerInterface $logger,
		private ILogger $errorLogger,
	) {
	}

	/**
	 * Sends a link for setting a new password. Says nothing about the outcome,
	 * because the caller must not reveal whether the account exists.
	 */
	public function requestReset(string $email): void
	{
		$user = $this->userRepository->findByEmail($email);

		if (
			$user === null
			|| $user->status !== UserStatus::Active
			|| $this->tokenRepository->existsForUser($user, new DateTimeImmutable(self::ResendInterval))
		) {
			return;
		}

		$token = bin2hex(random_bytes(32));
		$this->tokenRepository->deleteForUser($user);
		$this->tokenRepository->save(new PasswordResetToken($user, $this->hashToken($token)));

		try {
			$this->mailer->send($user, $token);
			$this->logger->info("User {$user->id} requested a password reset.");
		} catch (\Throwable $e) {
			$this->tokenRepository->deleteForUser($user);
			$this->errorLogger->log($e, ILogger::EXCEPTION);
		}
	}

	public function isTokenValid(string $token): bool
	{
		return $this->findToken($token) !== null;
	}

	/** @throws InvalidResetTokenException */
	public function resetPassword(string $token, string $newPassword): void
	{
		$user = $this->findToken($token)?->user;

		// Deleting first makes the link single-use even for simultaneous requests.
		if ($user === null || $this->tokenRepository->deleteForUser($user) === 0) {
			throw new InvalidResetTokenException('The reset link is invalid or has expired.');
		}

		$this->userProfileFacade->changePassword($user, $newPassword);
		$this->logger->notice("User {$user->id} has set a new password using a reset link.");
	}

	private function findToken(string $token): ?PasswordResetToken
	{
		$entity = $this->tokenRepository->findByHash($this->hashToken($token), new DateTimeImmutable(self::Validity));

		return $entity?->user->status === UserStatus::Active ? $entity : null;
	}

	private function hashToken(string $token): string
	{
		return hash('sha256', $token);
	}
}
