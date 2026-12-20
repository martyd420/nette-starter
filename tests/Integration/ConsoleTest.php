<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Model\User\Enum\UserRole;
use App\Model\User\Repository\UserRepository;
use App\Model\User\Service\PasswordService;
use Contributte\Console\Application;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tester\Assert;

require __DIR__ . '/IntegrationTestCase.php';

class ConsoleTest extends IntegrationTestCase
{
	protected function tearDown(): void
	{
		putenv('ADMIN_PASSWORD');
	}

	public function testMigrationsProduceTheMappedSchema(): void
	{
		$schemaTool = new SchemaTool($this->em);
		$schemaTool->dropDatabase();

		[$code, $output] = $this->runCommand(['command' => 'migrations:migrate']);
		Assert::same(0, $code, $output);

		$pending = array_filter(
			$schemaTool->getUpdateSchemaSql($this->em->getMetadataFactory()->getAllMetadata()),
			static fn (string $sql): bool => !str_contains($sql, 'doctrine_migrations'),
		);
		Assert::same([], array_values($pending));
	}

	public function testCreateAdmin(): void
	{
		putenv('ADMIN_PASSWORD=long enough password');
		[$code, $output] = $this->runCommand(['command' => 'app:create-admin', 'email' => 'boss@example.com']);
		Assert::same(0, $code, $output);

		$user = $this->container->getByType(UserRepository::class)->findByEmail('boss@example.com');
		Assert::notNull($user);
		Assert::same([UserRole::SuperAdmin], $user->roles);
		Assert::true(
			$this->container->getByType(PasswordService::class)->verify('long enough password', $user->passwordHash),
		);
	}

	public function testCreateAdminRejectsInvalidInput(): void
	{
		putenv('ADMIN_PASSWORD=long enough password');
		Assert::same(1, $this->runCommand(['command' => 'app:create-admin', 'email' => 'nonsense'])[0]);

		$this->createUser('taken@example.com');
		Assert::same(1, $this->runCommand(['command' => 'app:create-admin', 'email' => 'taken@example.com'])[0]);

		putenv('ADMIN_PASSWORD=short');
		Assert::same(1, $this->runCommand(['command' => 'app:create-admin', 'email' => 'boss@example.com'])[0]);
	}

	/**
	 * @param array<string, string> $arguments
	 * @return array{int, string}
	 */
	private function runCommand(array $arguments): array
	{
		$application = $this->container->getByType(Application::class);
		$application->setAutoExit(false);

		$input = new ArrayInput($arguments);
		$input->setInteractive(false);
		$output = new BufferedOutput();

		return [$application->run($input, $output), $output->fetch()];
	}
}

(new ConsoleTest())->run();
