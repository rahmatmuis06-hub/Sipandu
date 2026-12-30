<?php

$prefix = trim((string) env('WA_BOT_PREFIX', 'wa-bot'), '/');
if ($prefix === '') {
    $prefix = 'wa-bot';
}

return [
    'enabled' => filter_var(env('WA_BOT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'prefix' => $prefix,
    'graph_api_version' => trim((string) env('WA_BOT_GRAPH_VERSION', 'v21.0')),
    'graph_api_base' => 'https://graph.facebook.com',
];
