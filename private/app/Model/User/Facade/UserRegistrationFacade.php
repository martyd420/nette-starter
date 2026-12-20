<?php

declare(strict_types=1);

namespace App\Model\User\Facade;

use App\Model\User\Entity\User;
use App\Model\User\Entity\UserProfile;
use App\Model\User\Event\UserRegisteredEvent;
use App\Model\User\Exception\DuplicateEmailException;
use App\Model\User\Repository\UserRepository;
use App\Model\User\Service\PasswordService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\EventDispatcher\EventDispatcherInterface;

class UserRegistrationFacade
{
	public function __construct(
		private UserRepository $userRepository,
		private PasswordService $passwordService,
		private EventDispatcherInterface $eventDispatcher,
	) {
	}

	/** @throws DuplicateEmailException */
	public function register(RegistrationData $data): User
	{
		if ($this->userRepository->findByEmail($data->email)) {
			throw new DuplicateEmailException("Email {$data->email} already exists.");
		}

		$user = new User($data->email, $this->passwordService->hash($data->password));

		$em = $this->userRepository->getEntityManager();

		try {
			$em->wrapInTransaction(function () use ($em, $user, $data): void {
				$em->persist($user);

				$profile = new UserProfile($user);
				$profile->firstName = $data->firstName;
				$profile->lastName = $data->lastName;
				$user->profile = $profile;
				$em->persist($profile);
			});
		} catch (UniqueConstraintViolationException $e) {
			// Somebody else took the address after the check above.
			throw new DuplicateEmailException("Email {$data->email} already exists.", previous: $e);
		}

		$this->eventDispatcher->dispatch(new UserRegisteredEvent($user));

		return $user;
	}
}
