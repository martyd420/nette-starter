<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\User\Enum\UserRole;
use App\Model\User\Enum\UserStatus;
use App\Model\User\Exception\DuplicateEmailException;
use App\Model\User\Exception\UserChangeNotAllowedException;
use App\Model\User\Facade\RegistrationData;
use App\Model\User\Facade\UserAdminFacade;
use App\Model\User\Facade\UserRegistrationFacade;
use App\Model\User\Facade\UserUpdateData;
use App\Model\User\Repository\UserRepository;
use Tester\Assert;

require __DIR__ . '/IntegrationTestCase.php';

class UserManagementTest extends IntegrationTestCase
{
	private UserAdminFacade $facade;

	protected function setUp(): void
	{
		parent::setUp();
		$this->facade = $this->container->getByType(UserAdminFacade::class);
	}

	public function testRegistrationStoresUserWithProfile(): void
	{
		$user = $this->container->getByType(UserRegistrationFacade::class)
			->register(new RegistrationData('new@example.com', self::Password, 'John', 'Doe'));

		$stored = $this->reloadUser($user->id);
		Assert::same('new@example.com', $stored->email);
		Assert::same('John Doe', $stored->getName());
		Assert::same([UserRole::Customer], $stored->roles);
	}

	public function testConcurrentRegistrationIsReportedAsDuplicate(): void
	{
		$this->createUser('new@example.com');
		// Simulates the other request being faster than the check.
		$blindRepository = new class ($this->em) extends UserRepository {
			public function findByEmail(string $email): null
			{
				return null;
			}
		};
		$facade = new UserRegistrationFacade(
			$blindRepository,
			$this->container->getByType(\App\Model\User\Service\PasswordService::class),
			$this->container->getByType(\Psr\EventDispatcher\EventDispatcherInterface::class),
		);

		Assert::exception(
			fn () => $facade->register(new RegistrationData('new@example.com', self::Password, 'John', 'Doe')),
			DuplicateEmailException::class,
		);
	}

	public function testAdminUpdatesCustomer(): void
	{
		$admin = $this->createUser('admin@example.com', UserRole::Admin);
		$user = $this->createUser();

		$this->facade->updateUser(
			$user->id,
			new UserUpdateData('renamed@example.com', UserRole::Admin, UserStatus::Banned, 'Jane', 'Doe'),
			$admin->id,
		);

		$stored = $this->reloadUser($user->id);
		Assert::same('renamed@example.com', $stored->email);
		Assert::same([UserRole::Admin], $stored->roles);
		Assert::same(UserStatus::Banned, $stored->status);
		Assert::same('Jane Doe', $stored->getName());
	}

	public function testDuplicateEmailIsRejected(): void
	{
		$admin = $this->createUser('admin@example.com', UserRole::Admin);
		$user = $this->createUser();

		Assert::exception(
			fn () => $this->facade->updateUser(
				$user->id,
				new UserUpdateData('ADMIN@example.com', UserRole::Customer, UserStatus::Active),
				$admin->id,
			),
			DuplicateEmailException::class,
		);
	}

	public function testOnlySuperAdminManagesSuperAdmins(): void
	{
		$admin = $this->createUser('admin@example.com', UserRole::Admin);
		$superAdmin = $this->createUser('super@example.com', UserRole::SuperAdmin);
		$user = $this->createUser();
		$promotion = new UserUpdateData($user->email, UserRole::SuperAdmin, UserStatus::Active);

		Assert::exception(
			fn () => $this->facade->updateUser($user->id, $promotion, $admin->id),
			UserChangeNotAllowedException::class,
		);
		Assert::exception(
			fn () => $this->facade->updateUser(
				$superAdmin->id,
				new UserUpdateData($superAdmin->email, UserRole::Customer, UserStatus::Active),
				$admin->id,
			),
			UserChangeNotAllowedException::class,
		);

		$this->facade->updateUser($user->id, $promotion, $superAdmin->id);
		Assert::same([UserRole::SuperAdmin], $this->reloadUser($user->id)->roles);
	}

	public function testNobodyLocksThemselvesOut(): void
	{
		$superAdmin = $this->createUser('super@example.com', UserRole::SuperAdmin);

		Assert::exception(
			fn () => $this->facade->updateUser(
				$superAdmin->id,
				new UserUpdateData($superAdmin->email, UserRole::SuperAdmin, UserStatus::Banned),
				$superAdmin->id,
			),
			UserChangeNotAllowedException::class,
		);

		$this->facade->updateUser(
			$superAdmin->id,
			new UserUpdateData('renamed@example.com', UserRole::SuperAdmin, UserStatus::Active),
			$superAdmin->id,
		);
		Assert::same('renamed@example.com', $this->reloadUser($superAdmin->id)->email);
	}
}

(new UserManagementTest())->run();
