<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Examples;

use App\Presentation\Accessory\BootstrapHorizontalRenderer;
use App\Presentation\Accessory\BootstrapRenderer;
use App\Presentation\Admin\BaseAdminPresenter;
use Nette\Application\UI\Form;

/** Shows the bundled form renderers. Delete the whole directory when you no longer need it. */
final class ExamplesPresenter extends BaseAdminPresenter
{
	protected function createComponentBootstrapForm(): Form
	{
		$form = new Form(); // the admin UI is not translated
		$form->setRenderer(new BootstrapRenderer());

		$form->addText('name', 'First Name')->setRequired('First Name is required');
		$form->addInteger('random', 'Random number');
		$form->addSelect('role', 'Lorem', ['Lorem ipsum', 'Lorem Lorem ipsum']);
		$form->addTextArea('lorem', 'Textarea');
		$form->addCheckbox('dolor', 'I Lorem dolor only')->setDefaultValue(true);
		$form->addRadioList('radio', 'Select option', ['Lorem ipsum', 'Lorem Lorem ipsum'])->setDefaultValue(0);
		$form->addSubmit('send', 'Send');

		return $form;
	}

	protected function createComponentHorizontalBootstrapForm(): Form
	{
		$form = new Form(); // the admin UI is not translated
		$form->setRenderer(new BootstrapHorizontalRenderer());

		$form->addText('name', 'Name');
		$form->addText('email', 'Email');
		$form->addText('password', 'Password');
		$form->addSelect('role', 'Lorem', ['Lorem ipsum', 'Lorem Lorem ipsum']);
		$form->addCheckbox('remember', 'This is a checkbox. Dolor ipsum lorem!')->setDefaultValue(true);
		$form->addRadioList('radio', 'Select option', ['Lorem ipsum', 'Lorem Lorem ipsum', 'Other'])
			->setDefaultValue(1);
		$form->addSubmit('send', 'Send');

		return $form;
	}
}
