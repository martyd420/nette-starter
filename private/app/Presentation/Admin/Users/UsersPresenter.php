<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Users;

use App\Model\User\Entity\Address;
use App\Model\User\Entity\User;
use App\Model\User\Enum\UserRole;
use App\Model\User\Enum\UserStatus;
use App\Model\User\Exception\DuplicateEmailException;
use App\Model\User\Exception\UserChangeNotAllowedException;
use App\Model\User\Exception\UserNotFoundException;
use App\Model\User\Facade\UserAdminFacade;
use App\Model\User\Facade\UserUpdateData;
use App\Model\User\Factory\UsersGridFactory;
use App\Model\User\Repository\AddressRepository;
use App\Model\User\Repository\UserRepository;
use App\Presentation\Admin\BaseAdminPresenter;
use App\Presentation\Admin\Users\Factory\AddressFormFactory;
use Contributte\Datagrid\Datagrid;
use Nette\Application\UI\Form;

final class UsersPresenter extends BaseAdminPresenter
{
	private ?User $editedUser = null;
	private ?int $editedAddressId = null;

	public function __construct(
		private readonly UsersGridFactory $usersGridFactory,
		private readonly UserRepository $userRepository,
		private readonly AddressRepository $addressRepository,
		private readonly UserAdminFacade $userAdminFacade,
		private readonly AddressFormFactory $addressFormFactory,
	) {
		parent::__construct();
	}

	public function actionEdit(int $id): void
	{
		$this->editedUser = $this->userRepository->getById($id);
		if (!$this->editedUser) {
			$this->flashMessage('User not found', 'danger');
			$this->redirect('default');
		}

		$this['userForm']->setDefaults([
			'email' => $this->editedUser->email,
			'role' => $this->editedUser->roles[0]->value ?? null,
			'status' => $this->editedUser->status->value,
			'firstName' => $this->editedUser->profile?->firstName,
			'lastName' => $this->editedUser->profile?->lastName,
		]);
	}

	public function renderEdit(int $id): void
	{
		$this->template->editedUser = $this->editedUser;
	}

	public function actionAddressAdd(int $userId): void
	{
		$this->editedUser = $this->userRepository->getById($userId);
		if (!$this->editedUser) {
			$this->flashMessage('User not found', 'danger');
			$this->redirect('default');
		}
	}

	public function renderAddressAdd(int $userId): void
	{
		$this->template->editedUser = $this->editedUser;
		$this->template->isEdit = false;
		$this->setView('address');
	}

	public function actionAddressEdit(int $id): void
	{
		$address = $this->addressRepository->getById($id);
		if (!$address) {
			$this->flashMessage('Address not found', 'danger');
			$this->redirect('default');
		}
		$this->editedAddressId = $id;
		$this->editedUser = $address->user;
	}

	public function renderAddressEdit(int $id): void
	{
		$this->template->editedUser = $this->editedUser;
		$this->template->isEdit = true;
		$this->setView('address');
	}

	protected function createComponentAddressForm(): Form
	{
		return $this->addressFormFactory->create(
			$this->editedUser?->id,
			$this->editedAddressId,
			function (Address $address): void {
				$this->flashMessage('Address saved', 'success');
				$this->redirect('edit', ['id' => $address->user->id]);
			},
		);
	}

	protected function createComponentUserForm(): Form
	{
		$form = new Form();

		$form->addText('email', 'Email')
			->setRequired('Email is required')
			->addRule(Form::EMAIL, 'Invalid email format');

		$roles = array_column(UserRole::cases(), 'value', 'value');
		$form->addSelect('role', 'Role', $roles)
			->setRequired('Role is required');

		$statuses = array_column(UserStatus::cases(), 'value', 'value');
		$form->addSelect('status', 'Status', $statuses)
			->setRequired('Status is required');

		$form->addText('firstName', 'First Name');
		$form->addText('lastName', 'Last Name');

		$form->addSubmit('save', 'Save');

		$form->onSuccess[] = [$this, 'processUserForm'];

		return $form;
	}

	public function processUserForm(Form $form, \stdClass $values): void
	{
		if (!$this->editedUser) {
			$form->addError('User not found');

			return;
		}

		$data = new UserUpdateData(
			email: $values->email,
			role: UserRole::from($values->role),
			status: UserStatus::from($values->status),
			firstName: $values->firstName,
			lastName: $values->lastName,
		);

		try {
			$this->userAdminFacade->updateUser($this->editedUser->id, $data, (int) $this->getUser()->getId());
		} catch (UserNotFoundException | UserChangeNotAllowedException | DuplicateEmailException $e) {
			$form->addError($e->getMessage());

			return;
		}

		$this->flashMessage('User updated', 'success');
		$this->redirect('default');
	}

	protected function createComponentUsersGrid(): Datagrid
	{
		return $this->usersGridFactory->create();
	}
}
