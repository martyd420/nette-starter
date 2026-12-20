<?php

declare(strict_types=1);

namespace App\Presentation\Front\Password;

use App\Model\Factory\FormFactory;
use App\Model\User\Service\PasswordService;
use Nette\Application\UI\Form;

class PasswordFormFactory
{
	public function __construct(
		private FormFactory $formFactory,
	) {
	}

	/** @param callable(string $email): void $onSuccess */
	public function createRequestForm(callable $onSuccess): Form
	{
		$form = $this->formFactory->create();
		$form->addEmail('email', 'forms.email')
			->setRequired('forms.please_enter_email');
		$form->addSubmit('send', 'forms.send_reset_link');

		$form->onSuccess[] = function (Form $form, \stdClass $values) use ($onSuccess): void {
			$onSuccess($values->email);
		};

		return $form;
	}

	/** @param callable(string $password): void $onSuccess */
	public function createResetForm(callable $onSuccess): Form
	{
		$form = $this->formFactory->create();
		$password = $form->addPassword('password', 'forms.new_password')
			->setRequired('forms.please_enter_password')
			->addRule(Form::MinLength, 'forms.password_too_short', PasswordService::MinLength);
		$form->addPassword('passwordAgain', 'forms.password_again')
			->setRequired('forms.please_enter_password')
			->addRule(Form::Equal, 'forms.passwords_differ', $password);
		$form->addSubmit('send', 'forms.set_password');

		$form->onSuccess[] = function (Form $form, \stdClass $values) use ($onSuccess): void {
			$onSuccess($values->password);
		};

		return $form;
	}
}
