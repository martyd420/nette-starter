<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Bootstrap;
use App\Model\User\Entity\User;
use App\Model\User\Enum\UserRole;
use App\Model\User\Service\PasswordService;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nette\DI\Container;
use Tester\Environment;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';

/**
 * Runs against a real database described by the TEST_DB_* environment variables.
 * Everything in that database is deleted, so its name has to contain "test".
 */
abstract class IntegrationTestCase extends TestCase
{
	protected const Password = 'correct horse battery';

	protected Container $container;
	protected EntityManagerInterface $em;

	private static bool $schemaCreated = false;

	protected function setUp(): void
	{
		$database = getenv('TEST_DB_NAME');
		if ($database === false || $database === '') {
			Environment::skip('Set the TEST_DB_* environment variables to run integration tests.');
		}
		if (!str_contains($database, 'test')) {
			throw new \LogicException("Refusing to wipe database '$database': its name does not contain 'test'.");
		}

		// Debug mode makes the container rebuild itself after a change in the code.
		putenv('APP_DEBUG=1');
		Environment::lock('database', __DIR__ . '/../../private/temp');

		$this->container = (new Bootstrap())->createContainer(__DIR__ . '/../config/test.neon');
		$this->em = $this->container->getByType(EntityManagerInterface::class);

		if (!self::$schemaCreated) {
			$schemaTool = new SchemaTool($this->em);
			$schemaTool->dropDatabase();
			$schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
			self::$schemaCreated = true;
		}

		$this->deleteAllRows($this->em->getConnection());
	}

	protected function createUser(
		string $email = 'user@example.com',
		UserRole $role = UserRole::Customer,
	): User {
		$hash = $this->container->getByType(PasswordService::class)->hash(self::Password);
		$user = new User($email, $hash, $role);
		$this->em->persist($user);
		$this->em->flush();

		return $user;
	}

	/** Reads a user from the database, bypassing everything cached in the entity manager. */
	protected function reloadUser(int $id): User
	{
		$this->em->clear();

		return $this->em->find(User::class, $id) ?? throw new \LogicException("User $id not found.");
	}

	private function deleteAllRows(Connection $connection): void
	{
		$connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
		foreach ($this->em->getMetadataFactory()->getAllMetadata() as $metadata) {
			$table = $this->em->getConfiguration()->getQuoteStrategy()
				->getTableName($metadata, $connection->getDatabasePlatform());
			$connection->executeStatement("DELETE FROM $table");
		}
		$connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
	}
}
