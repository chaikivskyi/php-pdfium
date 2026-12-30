<?php
function with_reason(Throwable $e): string
{
    return $e->getMessage() . ' <- ' . ($e->getPrevious()?->getMessage() ?? 'none');
}

function php_command(string $options, string ...$args): string
{
    return implode(' ', [escapeshellarg(PHP_BINARY), getenv('TEST_PHP_EXTRA_ARGS'), $options, ...array_map('escapeshellarg', $args)]);
}

function quiet_php_command(string ...$args): string
{
    return php_command('-d display_errors=0 -d log_errors=0', ...$args);
}

function file_size_limit(int $blocks): string
{
    return "trap \"\" XFSZ; ulimit -f $blocks; ";
}

function skip_without_file_size_limit(int $blocks): void
{
    if (trim((string) shell_exec('(' . file_size_limit($blocks) . 'test "$(ulimit -f)" = ' . $blocks . ' && echo ok) 2>/dev/null')) !== 'ok') {
        die('skip the shell cannot limit file sizes');
    }
}

function php_requiring(string ...$files): string
{
    return '<?php ' . implode('', array_map(fn ($file) => 'require ' . var_export(__DIR__ . "/$file", true) . '; ', $files));
}

function open_descriptors(): int
{
    return is_dir('/proc/self/fd') ? count(scandir('/proc/self/fd')) : 0;
}

function open_temporary_files(): int
{
    $links = array_map(fn ($fd) => (string) @readlink($fd), glob('/proc/self/fd/*'));
    return count(preg_grep('~^' . preg_quote(sys_get_temp_dir(), '~') . '/php\w+( |$)~', $links));
}
