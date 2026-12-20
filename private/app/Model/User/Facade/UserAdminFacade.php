<?php

declare(strict_types=1);

namespace App\Model\User\Facade;

use App\Model\User\Entity\User;
use App\Model\User\Entity\UserProfile;
use App\Model\User\Enum\UserRole;
use App\Model\User\Exception\DuplicateEmailException;
use App\Model\User\Exception\UserChangeNotAllowedException;
use App\Model\User\Exception\UserNotFoundException;
use App\Model\User\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

class UserAdminFacade
{
	public function __construct(
		private UserRepository $userRepository,
	) {
	}

	/**
	 * @param int $actorId the administrator making the change
	 * @throws UserNotFoundException
	 * @throws UserChangeNotAllowedException
	 * @throws DuplicateEmailException
	 */
	public function updateUser(int $id, UserUpdateData $data, int $actorId): void
	{
		$user = $this->getUser($id);
		$this->checkPermission($user, $data, $this->getUser($actorId));

		$sameEmail = $this->userRepository->findByEmail($data->email);
		if ($sameEmail !== null && $sameEmail->id !== $id) {
			throw new DuplicateEmailException("Email {$data->email} already exists.");
		}

		$user->email = $data->email;
		$user->roles = [$data->role];
		$user->status = $data->status;

		$profile = $user->profile;
		if (!$profile) {
			$profile = new UserProfile($user);
			$user->profile = $profile;
			$this->userRepository->getEntityManager()->persist($profile);
		}

		$profile->firstName = $data->firstName;
		$profile->lastName = $data->lastName;

		try {
			$this->userRepository->save($user);
		} catch (UniqueConstraintViolationException $e) {
			// Somebody else took the address after the check above.
			throw new DuplicateEmailException("Email {$data->email} already exists.", previous: $e);
		}
	}

	/** @throws UserNotFoundException */
	private function getUser(int $id): User
	{
		return $this->userRepository->getById($id) ?? throw new UserNotFoundException("User $id not found.");
	}

	private function checkPermission(User $user, UserUpdateData $data, User $actor): void
	{
		$involvesSuperAdmin = $data->role === UserRole::SuperAdmin
			|| in_array(UserRole::SuperAdmin, $user->roles, true);

		if ($involvesSuperAdmin && !in_array(UserRole::SuperAdmin, $actor->roles, true)) {
			throw new UserChangeNotAllowedException('Only a superadmin can manage superadmin accounts.');
		}

		if ($user->id === $actor->id && ([$data->role] !== $user->roles || $data->status !== $user->status)) {
			throw new UserChangeNotAllowedException('You cannot change your own role or status.');
		}
	}
}
