<?php

declare(strict_types=1);

namespace App\Core\Logger;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Psr\Log\AbstractLogger;
use Tracy\ILogger;

/**
 * Writes to the `log` table over its own database connection. Logging therefore
 * never flushes unfinished entity changes, and a record survives a rollback or
 * a closed entity manager. If the database is unavailable, the record goes to
 * Tracy and the application carries on.
 */
class DatabaseLogger extends AbstractLogger
{
	public function __construct(
		private Connection $connection,
		private ILogger $fallbackLogger,
	) {
	}


	/** @param array<mixed> $context */
	public function log($level, string|\Stringable $message, array $context = []): void
	{
		try {
			$this->connection->insert('log', [
				'created_at' => new DateTimeImmutable(),
				'level' => (string) $level,
				'message' => (string) $message,
				'context' => json_encode($context, JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '',
				'source' => $this->findCaller(),
			], ['created_at' => 'datetime_immutable']);
		} catch (\Throwable $e) {
			$this->fallbackLogger->log("[$level] $message", ILogger::WARNING);
			$this->fallbackLogger->log($e, ILogger::EXCEPTION);
		}
	}


	private function findCaller(): string
	{
		$trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 10);

		foreach ($trace as $frame) {
			$file = $frame['file'] ?? null;
			if ($file === null || $file === __FILE__ || str_contains($file, 'psr/log')) {
				continue;
			}

			return basename($file);
		}

		return 'unknown';
	}
}
