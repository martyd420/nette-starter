<?php

declare(strict_types=1);

namespace App\Model\User\Service;

use App\Model\User\Entity\LoginAttempt;
use App\Model\User\Exception\TooManyLoginAttemptsException;
use App\Model\User\Repository\LoginAttemptRepository;
use DateTimeImmutable;
use Nette\Http\IRequest;

/**
 * Slows down password guessing. Failures are counted per e-mail and IP address,
 * so an attacker cannot lock the real user out from elsewhere, and per IP address
 * alone to stop one client from trying many accounts. Behind a reverse proxy,
 * set http.proxy in the configuration, otherwise all clients share one address.
 */
class LoginThrottleService
{
	public const MaxFailuresPerAccount = 5;
	public const MaxFailuresPerAddress = 50;
	private const Window = '-15 minutes';

	public function __construct(
		private LoginAttemptRepository $loginAttemptRepository,
		private IRequest $httpRequest,
	) {
	}

	/** @throws TooManyLoginAttemptsException */
	public function check(string $email): void
	{
		$ip = $this->getIpAddress();
		$since = new DateTimeImmutable(self::Window);

		if (
			$this->loginAttemptRepository->countSince($since, $ip, $this->normalize($email)) >= self::MaxFailuresPerAccount
			|| $this->loginAttemptRepository->countSince($since, $ip) >= self::MaxFailuresPerAddress
		) {
			throw new TooManyLoginAttemptsException('Too many failed login attempts.');
		}
	}

	public function recordFailure(string $email): void
	{
		$this->loginAttemptRepository->deleteOlderThan(new DateTimeImmutable(self::Window));
		$this->loginAttemptRepository->save(new LoginAttempt($this->normalize($email), $this->getIpAddress()));
	}

	public function clear(string $email): void
	{
		$this->loginAttemptRepository->deleteFor($this->getIpAddress(), $this->normalize($email));
	}

	private function normalize(string $email): string
	{
		return mb_substr(mb_strtolower($email), 0, 255);
	}

	private function getIpAddress(): string
	{
		return $this->httpRequest->getRemoteAddress() ?? 'unknown';
	}
}
