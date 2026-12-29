<?php

declare(strict_types=1);

/*
 * Fails when a test deletes a project directory directly, for example
 * File::deleteDirectory(storage_path()). A test deletes only paths it created.
 */

$deletion = '(?:deleteDirector(?:y|ies)|cleanDirectory|delete|unlink|rmdir)';
$projectPath = '(?:(?:storage|base|public|app|config|database|resource|lang)_path|(?:storage|base|public|config|database|resource|lang)Path)';
$pattern = '/\b'.$deletion.'\s*\([^;]*?\b'.$projectPath.'\s*\(/';

$found = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[1] ?? __DIR__, FilesystemIterator::SKIP_DOTS));

foreach ($files as $file) {
    if ($file->getExtension() !== 'php' || $file->getRealPath() === __FILE__) {
        continue;
    }

    $code = '';

    foreach (PhpToken::tokenize((string) file_get_contents($file->getPathname())) as $token) {
        // Comments and strings keep only their line breaks, so that line numbers stay correct.
        $code .= $token->is([T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE])
            ? str_repeat("\n", substr_count($token->text, "\n"))
            : $token->text;
    }

    preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE);

    foreach ($matches[0] as [$match, $offset]) {
        $found[] = $file->getPathname().':'.(substr_count($code, "\n", 0, $offset) + 1);
    }
}

if ($found !== []) {
    fwrite(STDERR, "Tests must not delete project directories:\n".implode("\n", $found)."\n");

    exit(1);
}
