<?php

declare(strict_types=1);

namespace App\Presentation\Front\Login;

use App\Model\Factory\FormFactory;
use App\Model\User\Exception\TooManyLoginAttemptsException;
use App\Model\User\Exception\UserBannedException;
use App\Model\User\Exception\UserNotActiveException;
use Nette;
use Nette\Application\UI\Form;
use stdClass;

class LoginFormFactory
{
	public function __construct(
		private Nette\Security\User $user,
		private FormFactory $formFactory,
	) {
	}

	public function create(): Form
	{
		$form = $this->formFactory->create();
		$form->addEmail('email', 'forms.email')
			->setRequired('forms.please_enter_email');

		$form->addPassword('password', 'forms.password')
			->setRequired('forms.please_enter_password');

		$form->addSubmit('send', 'forms.login');

		$form->onSuccess[] = function (Form $form, stdClass $data): void {
			try {
				$this->user->login($data->email, $data->password);
			} catch (TooManyLoginAttemptsException $e) {
				$form->addError('strings.too_many_attempts');
			} catch (UserBannedException $e) {
				$form->addError('strings.user_banned');
			} catch (UserNotActiveException $e) {
				$form->addError('strings.user_not_active');
			} catch (Nette\Security\AuthenticationException $e) {
				$form->addError('strings.invalid_credentials');
			}
		};

		return $form;
	}
}
