<?php

declare(strict_types=1);

namespace Proand\Bitrix\Include\Internal;

use InvalidArgumentException;
use RuntimeException;

/** @internal */
final readonly class ViewDirectory
{
    private string $root;

    public function __construct(string $viewDirectory)
    {
        $absolute = DIRECTORY_SEPARATOR === '/'
            ? str_starts_with(haystack: $viewDirectory, needle: '/')
            : preg_match(pattern: '~^[a-z]:[\\\\/]~i', subject: $viewDirectory);
        if (!$absolute || str_contains(haystack: $viewDirectory, needle: "\0")) {
            throw new InvalidArgumentException(message: 'An absolute view directory is required.');
        }

        $root = realpath(path: $viewDirectory);
        if ($root === false || !is_dir(filename: $root) || !is_readable(filename: $root)) {
            throw new InvalidArgumentException(message: 'View directory is not accessible.');
        }

        $this->root = rtrim(string: $root, characters: DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    public function resolve(string $view): ?string
    {
        # The name comes from application code, but it is validated as if it were untrusted.
        if (!preg_match(pattern: '~\A[a-z0-9_-]+(?:/[a-z0-9_-]+)*\z~', subject: $view)) {
            throw new InvalidArgumentException(message: 'Invalid view name.');
        }

        # Check each parent too. A missing leaf must not hide a link escaping the root.
        $path = $this->root;
        $parts = explode(separator: '/', string: $view . '.php');
        foreach ($parts as $index => $part) {
            $candidate = $path . $part;
            $resolved = realpath(path: $candidate);
            if ($resolved === false) {
                if (is_link(filename: $candidate) || file_exists(filename: $candidate)) {
                    throw new RuntimeException(message: 'Unresolvable view path.');
                }

                return null;
            }

            if (!str_starts_with(haystack: $resolved, needle: $this->root)) {
                throw new RuntimeException(message: 'View path leaves the view directory.');
            }

            $last = $index === array_key_last(array: $parts);
            if (!is_readable(filename: $resolved)
                || !($last ? is_file(filename: $resolved) : is_dir(filename: $resolved))
            ) {
                throw new RuntimeException(message: 'Invalid or unreadable view path.');
            }

            $path = $last ? $resolved : $resolved . DIRECTORY_SEPARATOR;
        }

        return $path;
    }
}
