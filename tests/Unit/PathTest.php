<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Include\MissingViewPolicy;
use Proand\Bitrix\Include\PhpViewRenderer;
use Proand\Bitrix\Include\Tests\Fixtures\Message;
use RuntimeException;

final class PathTest extends TestCase
{
    /** @return iterable<array{string}> */
    public static function invalidNames(): iterable
    {
        foreach (['', '../mail', 'x/../mail', '/mail', 'C:/mail', 'a\\b', 'mail.php', 'a//b', 'mail/',
            "a\0b", "mail\n", 'phar://test', 'php://filter', 'A', 'a%2fb', '.'] as $name) {
            yield [$name];
        }
    }

    #[DataProvider(methodName: 'invalidNames')]
    public function testOnlyLogicalNames(string $name): void
    {
        $renderer = new PhpViewRenderer(
            viewDirectory: __DIR__ . '/../Fixtures/views',
            missingView: MissingViewPolicy::Log,
        );
        $this->expectException(exception: InvalidArgumentException::class);
        $renderer->render(view: $name, data: new Message(text: ''));
    }

    public function testRelativeRootRejectedEvenIfItExists(): void
    {
        $this->expectException(exception: InvalidArgumentException::class);
        new PhpViewRenderer(viewDirectory: '.');
    }

    public function testNonexistentRootIsConfigurationError(): void
    {
        $this->expectException(exception: InvalidArgumentException::class);
        new PhpViewRenderer(viewDirectory: __DIR__ . '/not-found', missingView: MissingViewPolicy::Log);
    }

    /** @return iterable<array{string}> */
    public static function unsafePaths(): iterable
    {
        foreach (['link', 'dir/mail', 'dir/missing', 'dangling', 'folder'] as $name) {
            yield [$name];
        }
    }

    #[DataProvider(methodName: 'unsafePaths')]
    public function testLogCannotHideUnsafePaths(string $name): void
    {
        $base = sys_get_temp_dir() . '/kit-' . bin2hex(string: random_bytes(length: 8));
        $root = $base . '/views';
        $sibling = $base . '/views-other';
        mkdir(directory: $root, recursive: true);
        mkdir(directory: $sibling);
        touch(filename: $sibling . '/mail.php');
        symlink(target: $sibling . '/mail.php', link: $root . '/link.php');
        symlink(target: $sibling, link: $root . '/dir');
        symlink(target: $sibling . '/missing', link: $root . '/dangling.php');
        mkdir(directory: $root . '/folder.php');
        try {
            $renderer = new PhpViewRenderer(viewDirectory: $root, missingView: MissingViewPolicy::Log);
            $this->expectException(exception: RuntimeException::class);
            $renderer->render(view: $name, data: new Message(text: ''));
        } finally {
            unlink(filename: $root . '/link.php');
            unlink(filename: $root . '/dir');
            unlink(filename: $root . '/dangling.php');
            rmdir(directory: $root . '/folder.php');
            unlink(filename: $sibling . '/mail.php');
            rmdir(directory: $sibling);
            rmdir(directory: $root);
            rmdir(directory: $base);
        }
    }
}
