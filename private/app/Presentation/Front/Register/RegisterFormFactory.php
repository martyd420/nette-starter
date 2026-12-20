<?php

declare(strict_types=1);

namespace App\Presentation\Front\Register;

use App\Model\Factory\FormFactory;
use App\Model\User\Exception\DuplicateEmailException;
use App\Model\User\Facade\RegistrationData;
use App\Model\User\Facade\UserRegistrationFacade;
use App\Model\User\Service\PasswordService;
use Nette\Application\UI\Form;
use Nette\Forms\Controls\BaseControl;
use stdClass;

class RegisterFormFactory
{
	public function __construct(
		private UserRegistrationFacade $registrationFacade,
		private FormFactory $formFactory,
	) {
	}

	public function create(): Form
	{
		$form = $this->formFactory->create();
		$form->addEmail('email', 'forms.email')
			->setRequired('forms.please_enter_email');

		$form->addPassword('password', 'forms.password')
			->setRequired('forms.please_enter_password')
			->addRule(Form::MinLength, 'forms.password_too_short', PasswordService::MinLength);

		$form->addText('firstName', 'forms.name')
			->setRequired('forms.please_enter_name');

		$form->addText('lastName', 'forms.surname')
			->setRequired('forms.please_enter_surname');

		$form->addSubmit('send', 'forms.create_account');

		$form->onSuccess[] = function (Form $form, stdClass $values): void {
			$data = new RegistrationData(
				email: $values->email,
				password: $values->password,
				firstName: $values->firstName,
				lastName: $values->lastName,
			);

			try {
				$this->registrationFacade->register($data);
			} catch (DuplicateEmailException $e) {
				/** @var BaseControl $emailControl */
				$emailControl = $form['email'];
				$emailControl->addError('strings.email_taken');
			}
		};

		return $form;
	}
}
