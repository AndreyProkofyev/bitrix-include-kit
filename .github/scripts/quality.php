<?php

declare(strict_types=1);

chdir(directory: dirname(path: __DIR__, levels: 2));

function lint(string $source, string $label): void
{
    $process = proc_open(
        command: [PHP_BINARY, '-l'],
        descriptor_spec: [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => STDERR],
        pipes: $pipes,
    );
    if (!is_resource(value: $process)) {
        throw new RuntimeException(message: 'Could not start PHP lint.');
    }

    fwrite(stream: $pipes[0], data: $source);
    fclose(stream: $pipes[0]);
    $result = stream_get_contents(stream: $pipes[1]);
    fclose(stream: $pipes[1]);
    if (proc_close(process: $process) !== 0) {
        throw new RuntimeException(message: "Invalid PHP in $label: $result");
    }
}

function checkConstructs(string $source, string $label, bool $isLibrary): void
{
    $tokens = array_values(array: array_filter(
        array: PhpToken::tokenize(code: $source),
        callback: static fn (PhpToken $token): bool => !$token->isIgnorable(),
    ));
    foreach ($tokens as $index => $token) {
        $parts = explode(separator: '\\', string: strtolower(string: $token->text));
        if ($token->is(kind: [T_EVAL, '`'])
            || ($token->is(kind: [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE])
                && in_array(needle: end(array: $parts), haystack: [
                    'unserialize', 'assert', 'create_function', 'exec', 'shell_exec',
                    'system', 'passthru', 'popen', 'proc_open',
                ], strict: true)
                && !($label === './.github/scripts/quality.php' && end(array: $parts) === 'proc_open')
                && ($tokens[$index + 1]->text ?? null) === '(')
        ) {
            throw new RuntimeException(message: "Forbidden construct in $label:$token->line");
        }

        if (!$token->is(kind: [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE])) {
            continue;
        }

        $expression = '';
        for ($i = $index; isset($tokens[$i]) && $tokens[$i]->text !== ';'; ++$i) {
            $expression .= $tokens[$i]->text;
        }
        if (($label === './src/PhpViewRenderer.php' && $expression === 'requirefunc_get_arg(position:1)')
        ) {
            continue;
        }

        $suffix = $tokens[$index + 3] ?? null;
        if ($isLibrary
            || ($tokens[$index + 1]->id ?? null) !== T_DIR
            || ($tokens[$index + 2]->text ?? null) !== '.'
            || $suffix?->id !== T_CONSTANT_ENCAPSED_STRING
            || !preg_match(pattern: "~^'/[a-zA-Z0-9_./-]+\\.php'$~D", subject: $suffix->text)
            || ($tokens[$index + 4]->text ?? null) !== ';'
        ) {
            throw new RuntimeException(message: "Unexpected include expression in $label:$token->line");
        }
    }
}

$directories = new RecursiveCallbackFilterIterator(
    iterator: new RecursiveDirectoryIterator(directory: '.', flags: FilesystemIterator::SKIP_DOTS),
    callback: static fn (SplFileInfo $file): bool => !in_array(
        needle: $file->getFilename(),
        haystack: ['.git', '.phpunit.cache', 'vendor'],
        strict: true,
    ),
);
$phpFiles = 0;
$phpBlocks = 0;
foreach (new RecursiveIteratorIterator(iterator: $directories) as $file) {
    $path = $file->getPathname();
    if (in_array(needle: $file->getExtension(), haystack: ['php', 'stub'], strict: true)) {
        $source = (string) file_get_contents(filename: $path);
        lint(source: $source, label: $path);
        checkConstructs(source: $source, label: $path, isLibrary: str_starts_with(haystack: $path, needle: './src/'));
        ++$phpFiles;
    }
    if ($file->getExtension() === 'md') {
        preg_match_all(
            pattern: '/^\x60{3}php[ \t]*\R(.*?)^\x60{3}[ \t]*\r?$/ms',
            subject: (string) file_get_contents(filename: $path),
            matches: $blocks,
        );
        foreach ($blocks[1] as $index => $block) {
            $source = str_starts_with(haystack: ltrim(string: $block), needle: '<?') ? $block : "<?php\n" . $block;
            $label = $path . ' PHP block ' . ($index + 1);
            lint(source: $source, label: $label);
            checkConstructs(source: $source, label: $label, isLibrary: false);
            ++$phpBlocks;
        }
    }
}

echo "Lint and forbidden constructs: $phpFiles PHP files, $phpBlocks Markdown PHP blocks.\n";
