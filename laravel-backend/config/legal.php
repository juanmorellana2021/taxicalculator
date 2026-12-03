<?php

$read = static fn (string $file): ?string => is_file($path = resource_path("legal/{$file}"))
    ? str_replace("\r\n", "\n", trim(file_get_contents($path)))
    : null;

return [
    'enabled' => env('LEGAL_ACCEPTANCE_ENABLED', false),
    // When false, existing users are only notified; when true, they are blocked until they accept.
    'enforced' => env('LEGAL_ACCEPTANCE_ENFORCED', false),
    // Bump this when the text in resources/legal changes.
    'version' => env('LEGAL_DOCUMENT_VERSION', '2026-11-draft1'),
    'terms' => $read('terms.es.txt'),
    'privacy' => $read('privacy.es.txt'),
];
