<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\User\Enum\UserRole;
use App\Model\User\Enum\UserStatus;
use App\Model\User\Exception\TooManyLoginAttemptsException;
use App\Model\User\Service\Authenticator;
use App\Model\User\Service\LoginThrottleService;
use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Tester\Assert;

require __DIR__ . '/IntegrationTestCase.php';

class AuthenticationTest extends IntegrationTestCase
{
	private Authenticator $authenticator;

	protected function setUp(): void
	{
		parent::setUp();
		$this->authenticator = $this->container->getByType(Authenticator::class);
	}

	public function testSessionHoldsNeitherRolesNorPasswordHash(): void
	{
		$user = $this->createUser(role: UserRole::Admin);
		$stored = $this->signIn();

		Assert::same([], $stored->getRoles());
		Assert::notContains($user->passwordHash, $stored->getData());
	}

	public function testRoleChangeAppliesToSignedInUser(): void
	{
		$user = $this->createUser(role: UserRole::Admin);
		$stored = $this->signIn();
		Assert::same(['admin'], $this->authenticator->wakeupIdentity($stored)?->getRoles());

		$user->roles = [UserRole::Customer];
		$this->em->flush();

		Assert::same(['customer'], $this->authenticator->wakeupIdentity($stored)?->getRoles());
	}

	public function testBanSignsTheUserOut(): void
	{
		$user = $this->createUser();
		$stored = $this->signIn();

		$user->status = UserStatus::Banned;
		$this->em->flush();

		Assert::null($this->authenticator->wakeupIdentity($stored));
	}

	public function testPasswordChangeSignsTheUserOut(): void
	{
		$user = $this->createUser();
		$stored = $this->signIn();

		$user->passwordHash = 'another hash';
		$this->em->flush();

		Assert::null($this->authenticator->wakeupIdentity($stored));
	}

	public function testDeletedUserIsSignedOut(): void
	{
		$user = $this->createUser();
		$stored = $this->signIn();

		$this->em->remove($user);
		$this->em->flush();

		Assert::null($this->authenticator->wakeupIdentity($stored));
	}

	public function testRepeatedFailuresBlockEvenTheRightPassword(): void
	{
		$this->createUser();
		$this->failToSignIn('user@example.com', LoginThrottleService::MaxFailuresPerAccount);

		Assert::exception(fn () => $this->signIn(), TooManyLoginAttemptsException::class);
	}

	public function testUnknownAccountsAreThrottledTheSameWay(): void
	{
		$this->failToSignIn('nobody@example.com', LoginThrottleService::MaxFailuresPerAccount);

		Assert::exception(
			fn () => $this->authenticator->authenticate('nobody@example.com', 'whatever'),
			TooManyLoginAttemptsException::class,
		);
	}

	public function testSuccessfulLoginResetsTheCounter(): void
	{
		$this->createUser();
		$this->failToSignIn('user@example.com', LoginThrottleService::MaxFailuresPerAccount - 1);
		$this->signIn();
		$this->failToSignIn('user@example.com', LoginThrottleService::MaxFailuresPerAccount - 1);

		Assert::noError(fn () => $this->signIn());
	}

	private function signIn(): IIdentity
	{
		return $this->authenticator->sleepIdentity(
			$this->authenticator->authenticate('user@example.com', self::Password),
		);
	}

	private function failToSignIn(string $email, int $times): void
	{
		for ($i = 0; $i < $times; $i++) {
			$e = Assert::exception(
				fn () => $this->authenticator->authenticate($email, 'wrong password'),
				AuthenticationException::class,
			);
			Assert::false($e instanceof TooManyLoginAttemptsException);
		}
	}
}

(new AuthenticationTest())->run();
