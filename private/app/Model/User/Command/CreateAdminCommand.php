<?php

declare(strict_types=1);

namespace App\Model\User\Command;

use App\Model\User\Entity\User;
use App\Model\User\Enum\UserRole;
use App\Model\User\Repository\UserRepository;
use App\Model\User\Service\PasswordService;
use Nette\Utils\Validators;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Creates the first administrator. Fixtures are a development tool
 * and are not available in production.
 */
#[AsCommand(name: 'app:create-admin', description: 'Creates an administrator account')]
final class CreateAdminCommand extends Command
{
	public function __construct(
		private readonly UserRepository $userRepository,
		private readonly PasswordService $passwordService,
	) {
		parent::__construct();
	}

	protected function configure(): void
	{
		$this->addArgument('email', InputArgument::REQUIRED, 'E-mail address used to sign in');
		$this->setHelp(
			'The password is read from a hidden prompt, or from the ADMIN_PASSWORD environment variable '
			. 'when running non-interactively. It is never accepted as an argument, '
			. 'because arguments end up in the shell history.',
		);
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$io = new SymfonyStyle($input, $output);
		$email = $input->getArgument('email');

		if (!is_string($email) || !Validators::isEmail($email)) {
			$io->error('The e-mail address is not valid.');

			return Command::FAILURE;
		}

		if ($this->userRepository->findByEmail($email) !== null) {
			$io->error("User $email already exists.");

			return Command::FAILURE;
		}

		$password = $input->isInteractive()
			? $io->askHidden('Password')
			: getenv('ADMIN_PASSWORD');

		if (!is_string($password) || mb_strlen($password) < PasswordService::MinLength) {
			$io->error(sprintf('The password must have at least %d characters.', PasswordService::MinLength));

			return Command::FAILURE;
		}

		$this->userRepository->save(
			new User($email, $this->passwordService->hash($password), UserRole::SuperAdmin),
		);
		$io->success("Administrator $email has been created.");

		return Command::SUCCESS;
	}
}
