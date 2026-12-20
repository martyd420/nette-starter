<?php

declare(strict_types=1);

namespace App\Model\User\Service;

use App\Model\Factory\MailerFactory;
use App\Model\User\Entity\User;
use Contributte\Translation\Translator;
use Nette\Application\LinkGenerator;
use Nette\Mail\Message;

class PasswordResetMailer
{
	/**
	 * @param ?string $appUrl public URL of the application; without it, links would be built
	 *   from the Host header, which an attacker can forge to have the token sent to their server
	 */
	public function __construct(
		private ?string $appUrl,
		private bool $debugMode,
		private MailerFactory $mailerFactory,
		private LinkGenerator $linkGenerator,
		private Translator $translator,
	) {
	}

	public function send(User $user, string $token): void
	{
		$mail = new Message();
		$mail->setFrom($this->mailerFactory->getFromEmail())
			->addTo($user->email)
			->setSubject($this->translator->translate('strings.reset_mail_subject'))
			->setBody($this->translator->translate('strings.reset_mail_body', ['url' => $this->createUrl($token)]));

		$this->mailerFactory->create()->send($mail);
	}

	private function createUrl(string $token): string
	{
		if ($this->appUrl === null && !$this->debugMode) {
			throw new \LogicException("Set the 'appUrl' parameter in local.neon to send password reset links.");
		}

		$linkGenerator = $this->appUrl === null
			? $this->linkGenerator
			: $this->linkGenerator->withReferenceUrl(rtrim($this->appUrl, '/') . '/');

		return (string) $linkGenerator->link('Front:Password:reset', [
			'token' => $token,
			'lang' => $this->translator->getLocale(),
		]);
	}
}
