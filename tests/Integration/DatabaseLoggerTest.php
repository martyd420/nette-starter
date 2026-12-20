<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Logger\DatabaseLogger;
use Doctrine\DBAL\DriverManager;
use Psr\Log\LoggerInterface;
use Tester\Assert;
use Tracy\ILogger;

require __DIR__ . '/IntegrationTestCase.php';

class DatabaseLoggerTest extends IntegrationTestCase
{
	public function testLoggingDoesNotSaveUnfinishedChanges(): void
	{
		$user = $this->createUser();
		$user->email = 'unfinished@example.com';

		$this->container->getByType(LoggerInterface::class)->info('Something happened', ['key' => 'value']);

		Assert::same('user@example.com', $this->reloadUser($user->id)->email);
		$log = $this->em->getConnection()->fetchAssociative('SELECT * FROM log');
		Assert::type('array', $log);
		Assert::same('info', $log['level']);
		Assert::same('Something happened', $log['message']);
		Assert::same('{"key":"value"}', $log['context']);
		Assert::same('DatabaseLoggerTest.php', $log['source']);
	}

	public function testRecordSurvivesRollback(): void
	{
		$connection = $this->em->getConnection();
		$connection->beginTransaction();
		$this->container->getByType(LoggerInterface::class)->error('Before rollback');
		$connection->rollBack();

		Assert::same('Before rollback', $connection->fetchOne('SELECT message FROM log'));
	}

	public function testDatabaseOutageDoesNotBreakTheApplication(): void
	{
		$fallback = new class () implements ILogger {
			/** @var list<mixed> */
			public array $logged = [];

			public function log(mixed $value, string $level = self::INFO)
			{
				$this->logged[] = $value;
			}
		};
		$unreachable = DriverManager::getConnection(['driver' => 'pdo_mysql', 'host' => '127.0.0.1', 'port' => 1]);

		(new DatabaseLogger($unreachable, $fallback))->warning('Lost?');

		Assert::same('[warning] Lost?', $fallback->logged[0]);
		Assert::type(\Throwable::class, $fallback->logged[1]);
	}
}

(new DatabaseLoggerTest())->run();
