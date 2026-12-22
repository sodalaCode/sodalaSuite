<?php

/**
 * Makes the classes of the suite usable without an installation: there is no database,
 * no cache and no request. Everything a test needs from these is provided by `Environment`.
 */

namespace tests;

use wcf\system\WCF;

\error_reporting(\E_ALL);
\ini_set('display_errors', '1');
\ini_set('memory_limit', '1G');

// Every warning, notice and deprecation is an error. The only exception are deprecations
// within the bundled third party libraries, because these cannot be fixed here.
\set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(\error_reporting() & $severity)) {
        return true;
    }

    if (
        ($severity === \E_DEPRECATED || $severity === \E_USER_DEPRECATED)
        && \str_contains(\str_replace('\\', '/', $file), '/lib/system/api/')
    ) {
        return true;
    }

    throw new \ErrorException($message, 0, $severity, $file, $line);
});

\define('tests\REPOSITORY_DIR', \dirname(__DIR__) . '/');
\define('WCF_DIR', REPOSITORY_DIR . 'wcfsetup/install/files/');
\define('RELATIVE_WCF_DIR', '');
\define('WCF_N', 1);
\define('PACKAGE_ID', 1);
\define('NO_IMPORTS', true);
\define('SIGNATURE_SECRET', 'only-used-for-the-tests');

\define('TMP_DIR', \sys_get_temp_dir() . '/wcf-tests-' . \bin2hex(\random_bytes(8)) . '/');
\mkdir(TMP_DIR, 0700);
\register_shutdown_function(static function (): void {
    foreach (\glob(TMP_DIR . '*') as $file) {
        \unlink($file);
    }
    \rmdir(TMP_DIR);
});

\spl_autoload_register(static function (string $className): void {
    $path = match (true) {
        \str_starts_with($className, 'wcf\\') => WCF_DIR . 'lib/' . \substr($className, 4) . '.class.php',
        \str_starts_with($className, 'tests\\') => __DIR__ . '/' . \substr($className, 6) . '.php',
        default => null,
    };

    if ($path !== null && \is_file($path = \str_replace('\\', '/', $path))) {
        require_once $path;
    }
});

// This does not start the framework, it only defines the version and `TIME_NOW`.
\class_exists(WCF::class);

// Use the default value of every option, the types match `OptionEditor::rebuild()`.
\define('ENABLE_ENTERPRISE_MODE', 0);
foreach (\simplexml_load_file(REPOSITORY_DIR . 'com.woltlab.wcf/option.xml')->import->options->option as $option) {
    $constantName = \strtoupper($option['name']);
    if (!\defined($constantName)) {
        \define($constantName, match ((string)$option->optiontype) {
            'boolean', 'integer' => (int)$option->defaultvalue,
            default => (string)$option->defaultvalue,
        });
    }
}

Environment::reset();
