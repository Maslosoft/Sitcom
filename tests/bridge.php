<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Maslosoft\Cli\Shared\Io;
use Maslosoft\Signals\Builder\IO\PhpFile;
use Maslosoft\Sitcom\Application\Application;
use Maslosoft\Sitcom\Command;
use Maslosoft\Sitcom\Helpers\CommandWrapper;
use Maslosoft\Sitcom\Sitcom;
use Symfony\Component\Console\Application as Console;
use Symfony\Component\Console\Command\Command as ConsoleCommand;
use Symfony\Component\Console\Tester\CommandTester;

require dirname(__DIR__) . '/vendor/autoload.php';

function check(bool $condition, string $message): void
{
	if (!$condition)
	{
		throw new RuntimeException($message);
	}
}

final class FailingWriter extends PhpFile
{
	public function write($data): bool
	{
		return false;
	}
}

// Use a clean project so the checked-in definitions cannot mask a broken collect.
$root = dirname(__DIR__);
$cwd = getcwd();
$temp = sys_get_temp_dir() . '/sitcom-' . bin2hex(random_bytes(8));
check(mkdir($temp, 0700) && chdir($temp), 'Could not create the test project.');

try
{
	$paths = json_encode([$root . '/src', $root . '/vendor/maslosoft/signals/src'], JSON_THROW_ON_ERROR);
	file_put_contents('signals.yml', "paths: $paths\n");
	file_put_contents('sitcom.yml', "require:\n  - first.php\n  - second.php\n");
	mkdir('nested');
	file_put_contents('first.php', '<?php chdir(__DIR__ . "/nested");');
	file_put_contents('second.php', '<?php chdir(__DIR__); file_put_contents("loaded", "x", FILE_APPEND);');

	$app = new Application();
	check($app->has('collect') && !$app->has('signals:build'), 'Unexpected initial commands.');
	check($app->getVersion() === InstalledVersions::getPrettyVersion('maslosoft/sitcom'), 'Wrong version.');

	$collect = new CommandTester($app->get('collect'));
	check($collect->execute([]) === ConsoleCommand::SUCCESS, 'Collection failed.');
	$definitions = 'generated/signals-definition.php';
	check(
		is_file($definitions) && file_get_contents($definitions) === file_get_contents("$root/$definitions"),
		'Run php sitcom collect and commit the updated definitions.'
	);

	$app = new Application();
	check($app->has('signals:build') && $app->has('signals:preview'), 'Missing Signals commands after collect.');
	check(file_get_contents('loaded') === 'x', 'The bootstrap must run exactly once.');

	$host = new Console();
	(new Sitcom())->addCommands($host);
	check($host->has('signals:build') && !$host->has('collect'), 'Unexpected commands in the host application.');
	check($host->get('signals:build')->getApplication() === $host, 'Wrong command owner.');
	$signal = new Command(new CommandWrapper($host));
	$plain = new ConsoleCommand('plain');
	$signal->add($plain);
	check($host->get('plain') === $plain, 'Command without a namespace was not preserved.');

	file_put_contents('signals.yml', "paths: []\nio: FailingWriter\n");
	check($collect->execute([]) === ConsoleCommand::FAILURE, 'Write failure returned success.');
	check(str_contains($collect->getDisplay(), 'Could not save'), 'Missing write error message.');
	echo "Sitcom bridge tests passed.\n";
}
finally
{
	chdir($cwd);
	Io::rmdir($temp);
}
