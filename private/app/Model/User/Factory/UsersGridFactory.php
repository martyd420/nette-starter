<?php

declare(strict_types=1);

namespace App\Model\User\Factory;

use App\Model\Factory\DatagridFactory;
use App\Model\User\Repository\UserRepository;
use Contributte\Datagrid\Datagrid;

class UsersGridFactory
{
	public function __construct(
		private UserRepository $userRepository,
		private DatagridFactory $datagridFactory,
	) {
	}

	public function create(): Datagrid
	{
		$grid = $this->datagridFactory->create();
		// The fetch join saves one query per row for the profile, which getName() needs.
		$grid->setDataSource(
			$this->userRepository->createQueryBuilder('u')
				->leftJoin('u.profile', 'p')
				->addSelect('p'),
		);

		$grid->addColumnNumber('id', 'ID');
		$grid->addColumnText('email', 'Email')->setFilterText();
		$grid->addColumnText('name', 'Name');
		$grid->addColumnText('status', 'Status');

		$grid->addAction('edit', 'Edit', 'edit', ['id' => 'id'])
			->setIcon('pencil')
			->setClass('btn btn-xs btn-primary');

		return $grid;
	}
}
