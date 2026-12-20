<?php

declare(strict_types=1);

namespace App;

use Nette;
use Nette\Bootstrap\Configurator;

class Bootstrap
{
	private readonly Configurator $configurator;
	private readonly string $rootDir;

	public function __construct()
	{
		$this->rootDir = dirname(__DIR__);
		$this->configurator = new Configurator();
		$this->configurator->setDebugMode(self::isDebugMode());
		$this->configurator->setTempDirectory($this->rootDir . '/temp');
	}


	/**
	 * The APP_DEBUG environment variable wins when it is set; otherwise debug mode
	 * is on only for requests coming from localhost. Never set APP_DEBUG=1 on
	 * a publicly reachable server.
	 */
	public static function isDebugMode(): bool
	{
		$env = getenv('APP_DEBUG');

		return $env === false || $env === ''
			? Configurator::detectDebugMode()
			: filter_var($env, FILTER_VALIDATE_BOOL);
	}


	/** Entry point of the web application and the console. */
	public function boot(): Nette\DI\Container
	{
		$this->configurator->enableTracy($this->rootDir . '/log');

		return $this->createContainer($this->rootDir . '/config/local.neon');
	}


	/** Builds the container alone; tests pass their own file instead of local.neon. */
	public function createContainer(string $localConfig): Nette\DI\Container
	{
		$this->configurator->createRobotLoader()
			->addDirectory(__DIR__)
			->register();

		$this->configurator->addConfig($this->rootDir . '/config/common.neon');
		$this->configurator->addConfig($this->rootDir . '/config/services.neon');

		if (is_file($localConfig)) {
			$this->configurator->addConfig($localConfig);
		}

		return $this->configurator->createContainer();
	}
}
