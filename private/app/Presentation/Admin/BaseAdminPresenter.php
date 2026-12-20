<?php

declare(strict_types=1);

namespace App\Presentation\Admin;

use App\Model\User\Enum\UserRole;
use Nette;

class BaseAdminPresenter extends Nette\Application\UI\Presenter
{
	public function startup(): void
	{
		parent::startup();

		if (!$this->getUser()->isLoggedIn()) {
			$this->redirect(':Front:Login:');
		}

		foreach (UserRole::Administrators as $role) {
			if ($this->getUser()->isInRole($role->value)) {
				return;
			}
		}

		$this->error('Administrators only.', Nette\Http\IResponse::S403_Forbidden);
	}
}
