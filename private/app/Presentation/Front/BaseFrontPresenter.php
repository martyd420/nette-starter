<?php

declare(strict_types=1);

namespace App\Presentation\Front;

use App\Model\Factory\LangFormFactory;
use Nette;
use Nette\Application\Attributes\Persistent;
use Nette\Application\Attributes\Requires;
use Nette\DI\Attributes\Inject;

class BaseFrontPresenter extends Nette\Application\UI\Presenter
{
	#[Inject]
	public \Contributte\Translation\Translator $translator;

	#[Inject]
	public LangFormFactory $langFormFactory;

	#[Persistent]
	public string $lang = 'en';


	public function startup(): void
	{
		parent::startup();

		if (!in_array($this->lang, $this->translator->getLocalesWhitelist() ?? [], true)) {
			$this->error("Unknown language '$this->lang'.");
		}

		$this->translator->setLocale($this->lang);
	}


	protected function createComponentLangForm(): Nette\Application\UI\Form
	{
		return $this->langFormFactory->create($this->lang, function (string $lang): void {
			$this->redirect('this', ['lang' => $lang]);
		});
	}


	/**
	 * A signal rather than an action: a cross-site request fails the same-origin
	 * check and Nette redirects back to the page without the signal, so a foreign
	 * page cannot log the user out (logout CSRF).
	 */
	#[Requires(sameOrigin: true)]
	public function handleLogout(): void
	{
		$this->getUser()->logout();
		$this->flashMessage($this->translator->translate('strings.logout_success'));
		$this->redirect('Home:default');
	}

}
