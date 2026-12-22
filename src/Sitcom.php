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

use Composer\InstalledVersions;
use Maslosoft\Cli\Shared\ConfigReader;
use Maslosoft\Cli\Shared\Helpers\FileIO;
use Maslosoft\Signals\Signal;
use Maslosoft\Sitcom\Helpers\CommandWrapper;
use Symfony\Component\Console\Application;
use UnexpectedValueException;

/**
 * @property-read string $version
 */
class Sitcom
{
	public const ConfigName = 'sitcom';

	public function __construct(string $configName = self::ConfigName)
	{
		$config = (new ConfigReader($configName))->toArray();
		$files = $config['require'] ?? [];
		if (!is_array($files))
		{
			throw new UnexpectedValueException("$configName.yml must specify require as a list of files.");
		}
		// A bootstrap may change the working directory for the rest of the application.
		$root = FileIO::getRootPath();
		foreach ($files as $file)
		{
			if (!is_string($file) || $file === '')
			{
				throw new UnexpectedValueException("Invalid bootstrap path in $configName.yml.");
			}
			$path = $root . $file;
			if (!is_file($path) || !is_readable($path))
			{
				throw new UnexpectedValueException("Cannot read bootstrap file '$path' from $configName.yml.");
			}
			require_once $path;
		}
	}

	public function addCommands(Application $app): void
	{
		$signal = new Signal();
		$signal->init();
		$signal->emit(new Command(new CommandWrapper($app)));
	}

	public function __get($name)
	{
		return $this->{'get' . ucfirst($name)}();
	}

	public function __set($name, $value)
	{
		$this->{'set' . ucfirst($name)}($value);
	}

	public function getVersion(): string
	{
		return InstalledVersions::getPrettyVersion('maslosoft/sitcom') ?? 'dev';
	}
}
