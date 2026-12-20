<?php

declare(strict_types=1);

namespace App\Model\Factory;

use Contributte\Datagrid\Datagrid;

class DatagridFactory
{
	public function create(): Datagrid
	{
		Datagrid::$iconPrefix = 'bi bi-';

		$grid = new Datagrid();
		$grid->setItemsPerPageList([20, 50, 100], false);
		$grid->setAutoSubmit();

		return $grid;
	}
}
