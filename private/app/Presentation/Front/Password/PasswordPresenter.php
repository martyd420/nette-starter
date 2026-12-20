<?php

declare(strict_types=1);

namespace App\Presentation\Front\Password;

use App\Model\User\Exception\InvalidResetTokenException;
use App\Model\User\Facade\PasswordResetFacade;
use App\Presentation\Front\BaseFrontPresenter;
use Nette\Application\UI\Form;

final class PasswordPresenter extends BaseFrontPresenter
{
	private string $token = '';

	public function __construct(
		private readonly PasswordResetFacade $passwordResetFacade,
		private readonly PasswordFormFactory $passwordFormFactory,
	) {
		parent::__construct();
	}

	public function actionReset(string $token): void
	{
		$this->getHttpResponse()->setHeader('Referrer-Policy', 'no-referrer');

		if (!$this->passwordResetFacade->isTokenValid($token)) {
			$this->rejectToken();
		}

		$this->token = $token;
	}

	protected function createComponentRequestForm(): Form
	{
		return $this->passwordFormFactory->createRequestForm(function (string $email): void {
			$this->passwordResetFacade->requestReset($email);
			// The same answer whether the account exists or not.
			$this->flashMessage($this->translator->translate('strings.reset_link_sent'), 'success');
			$this->redirect('Login:default');
		});
	}

	protected function createComponentResetForm(): Form
	{
		return $this->passwordFormFactory->createResetForm(function (string $password): void {
			try {
				$this->passwordResetFacade->resetPassword($this->token, $password);
			} catch (InvalidResetTokenException) {
				$this->rejectToken();
			}

			$this->flashMessage($this->translator->translate('strings.password_changed'), 'success');
			$this->redirect('Login:default');
		});
	}

	private function rejectToken(): never
	{
		$this->flashMessage($this->translator->translate('strings.reset_link_invalid'), 'error');
		$this->redirect('default');
	}
}
