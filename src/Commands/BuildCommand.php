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

namespace Maslosoft\Sitcom\Commands;

use Maslosoft\Cli\Shared\Io;
use Maslosoft\Signals\Signal;
use Maslosoft\Signals\Utility;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'collect',
	description: 'Build the Signals definitions for console commands',
	help: 'Scan the paths configured in signals.yml. New commands are available on the next run.',
)]
class BuildCommand extends Command
{
	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$signal = new Signal();
		if (!is_dir($signal->runtimePath))
		{
			Io::mkdir($signal->runtimePath);
		}

		if (!(new Utility($signal))->generate())
		{
			$output->writeln('<error>Could not save the Signals definitions.</error>');
			return self::FAILURE;
		}

		return self::SUCCESS;
	}
}
