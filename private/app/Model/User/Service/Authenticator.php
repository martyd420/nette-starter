<?php

declare(strict_types=1);

namespace App\Model\User\Service;

use App\Model\User\Entity\User;
use App\Model\User\Enum\UserRole;
use App\Model\User\Enum\UserStatus;
use App\Model\User\Exception\TooManyLoginAttemptsException;
use App\Model\User\Exception\UserBannedException;
use App\Model\User\Exception\UserNotActiveException;
use App\Model\User\Repository\UserRepository;
use Nette\Security\AuthenticationException;
use Nette\Security\Authenticator as IAuthenticator;
use Nette\Security\IdentityHandler;
use Nette\Security\IIdentity;
use Nette\Security\SimpleIdentity;
use Psr\Log\LoggerInterface;

/**
 * Signs users in and keeps the session in step with the database. The session
 * holds only the user ID and a password fingerprint; roles and status are read
 * again on every request. A user who is no longer active, or whose password has
 * changed since signing in, is signed out.
 */
class Authenticator implements IAuthenticator, IdentityHandler
{
	public function __construct(
		private UserRepository $userRepository,
		private PasswordService $passwordService,
		private LoginThrottleService $loginThrottle,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * @throws AuthenticationException
	 * @throws TooManyLoginAttemptsException
	 * @throws UserBannedException
	 * @throws UserNotActiveException
	 */
	public function authenticate(string $username, string $password): SimpleIdentity
	{
		$this->loginThrottle->check($username);
		$user = $this->userRepository->findByEmail($username);

		if (!$user) {
			// Takes as long as verifying a password, so the response time
			// does not reveal whether the account exists.
			$this->passwordService->hash($password);
			$this->loginThrottle->recordFailure($username);

			throw new AuthenticationException('User not found.', self::IdentityNotFound);
		}

		if (!$this->passwordService->verify($password, $user->passwordHash)) {
			$this->loginThrottle->recordFailure($username);
			$this->logger->notice("User {$user->id} failed to login.");

			throw new AuthenticationException('Invalid password.', self::InvalidCredential);
		}

		if ($user->status === UserStatus::Banned) {
			$this->logger->notice("User {$user->id} is banned, login cancelled.");

			throw new UserBannedException('User is banned.', self::NotApproved);
		}

		if ($user->status !== UserStatus::Active) {
			$this->logger->notice("User {$user->id} is not active, login cancelled.");

			throw new UserNotActiveException('User is not active.', self::NotApproved);
		}

		$this->loginThrottle->clear($username);
		$this->logger->info("User {$user->id} logged in.");

		return $this->createIdentity($user);
	}

	public function sleepIdentity(IIdentity $identity): IIdentity
	{
		return new SimpleIdentity(
			$identity->getId(),
			[],
			['passwordFingerprint' => $identity->getData()['passwordFingerprint'] ?? ''],
		);
	}

	public function wakeupIdentity(IIdentity $identity): ?IIdentity
	{
		$user = $this->userRepository->getById((int) $identity->getId());
		$fingerprint = $identity->getData()['passwordFingerprint'] ?? '';

		if (
			$user === null
			|| $user->status !== UserStatus::Active
			|| !is_string($fingerprint)
			|| !hash_equals($this->createPasswordFingerprint($user), $fingerprint)
		) {
			return null;
		}

		return $this->createIdentity($user);
	}

	private function createIdentity(User $user): SimpleIdentity
	{
		return new SimpleIdentity(
			$user->id,
			array_values(array_map(static fn (UserRole $role): string => $role->value, $user->roles)),
			[
				'email' => $user->email,
				'passwordFingerprint' => $this->createPasswordFingerprint($user),
			],
		);
	}

	/** A digest, so the password hash itself never reaches the session storage. */
	private function createPasswordFingerprint(User $user): string
	{
		return hash('sha256', $user->passwordHash);
	}
}
