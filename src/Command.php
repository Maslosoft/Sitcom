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

namespace Maslosoft\Sitcom;

use Maslosoft\Sitcom\Helpers\CommandWrapper;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

/**
 * Emitted for each application that requests commands from Signals.
 */
class Command
{
	public function __construct(private readonly CommandWrapper $app)
	{
	}

	public function add(SymfonyCommand $command, string $namespace = ''): void
	{
		$this->app->add($command, $namespace);
	}
}
