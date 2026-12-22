<?php

declare(strict_types=1);

/**
 * This software package is licensed under AGPL, Commercial license.
 *
 * @package maslosoft/sitcom
 * @licence AGPL, Commercial
 * @copyright Copyright (c) Piotr Masełkowski <pmaselkowski@gmail.com>
 * @copyright Copyright (c) Maslosoft
 * @link http://maslosoft.com/sitcom/
 */

namespace Maslosoft\Sitcom\Helpers;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

class CommandWrapper
{
	public function __construct(private readonly Application $app)
	{
	}

	public function add(Command $command, string $namespace = ''): void
	{
		if ($namespace !== '')
		{
			$command->setName($namespace . ':' . $command->getName());
		}
		$this->app->addCommand($command);
	}
}
