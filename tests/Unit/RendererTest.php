<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include\Tests\Unit;

use DomainException;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Include\MissingViewPolicy;
use Proand\Bitrix\Include\PhpViewRenderer;
use Proand\Bitrix\Include\Tests\Fixtures\Message;
use Psr\Log\AbstractLogger;
use RuntimeException;

final class RendererTest extends TestCase
{
    private const string DIRECTORY = __DIR__ . '/../Fixtures/views';

    public function testOnlyDataIsInScope(): void
    {
        $renderer = new PhpViewRenderer(viewDirectory: self::DIRECTORY);
        $this->assertSame(expected: 'data', actual: $renderer->render(view: 'scope', data: new Message(text: 'private')));
    }

    public function testRepeatedAndNestedRenderingRestoresOuterData(): void
    {
        $renderer = new PhpViewRenderer(viewDirectory: self::DIRECTORY);
        $outer = new Message(
            text: 'A',
            nested: static fn (): string => $renderer->render(view: 'message', data: new Message(text: 'B')),
        );
        $this->assertSame(expected: 'A(B)A', actual: $renderer->render(view: 'message', data: $outer));
        $this->assertSame(expected: 'C', actual: $renderer->render(view: 'message', data: new Message(text: 'C')));
    }

    public function testStaticViewWithEmptyDto(): void
    {
        $renderer = new PhpViewRenderer(viewDirectory: self::DIRECTORY);
        $this->assertStringContainsString(
            needle: 'Самовывоз',
            haystack: $renderer->render(view: 'static', data: new \stdClass()),
        );
    }

    public function testExceptionCleansNestedBuffersAndPreservesCaller(): void
    {
        $renderer = new PhpViewRenderer(viewDirectory: self::DIRECTORY);
        ob_start();
        $level = ob_get_level();
        try {
            echo 'before';
            $renderer->render(view: 'broken', data: new Message(text: ''));
            $this->fail(message: 'Expected failure from view.');
        } catch (DomainException $error) {
            $this->assertSame(expected: 'View failed.', actual: $error->getMessage());
            $this->assertSame(expected: $level, actual: ob_get_level());
            $this->assertSame(expected: 'before', actual: ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    public function testBothPoliciesLogOnlyViewNameAndDtoClass(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, mixed, array<mixed>}> */
            public array $records = [];

            /** @param array<mixed> $context */
            public function log(mixed $level, mixed $message, array $context = []): void
            {
                $this->records[] = [$level, $message, $context];
            }
        };
        $data = new Message(text: 'recipient@example.test');
        $strict = new PhpViewRenderer(viewDirectory: self::DIRECTORY, logger: $logger);
        try {
            $strict->render(view: 'account/card', data: $data);
            $this->fail(message: 'Missing view silently skipped.');
        } catch (RuntimeException $error) {
            $this->assertSame(expected: 'Missing view: account/card', actual: $error->getMessage());
        }

        $production = new PhpViewRenderer(
            viewDirectory: self::DIRECTORY,
            logger: $logger,
            missingView: MissingViewPolicy::Log,
        );
        $this->assertSame(expected: '', actual: $production->render(view: 'account/card', data: $data));
        $record = ['error', 'Missing view', [
            'event' => 'include.view_missing',
            'view' => 'account/card',
            'dataClass' => Message::class,
        ]];
        $this->assertSame(expected: [$record, $record], actual: $logger->records);
        $this->assertSame(expected: $data->text, actual: $production->render(view: 'message', data: $data));
    }

    public function testDefaultPolicyIsThrow(): void
    {
        $renderer = new PhpViewRenderer(viewDirectory: self::DIRECTORY);
        $this->expectException(exception: RuntimeException::class);
        $renderer->render(view: 'missing', data: new Message(text: ''));
    }
}
