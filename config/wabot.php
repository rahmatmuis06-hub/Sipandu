<?php

$subdomain = trim((string) env('WA_BOT_SUBDOMAIN', 'wa.sipandu.bpmpgorontalo.id'));
$rawAllowed = (string) env(
    'WA_BOT_ALLOWED_HOSTS',
    'wa.sipandu.bpmpgorontalo.id,wa.sipandu.test,wa.localhost'
);

$hosts = array_filter(array_map(
    static fn (string $host): string => strtolower(trim($host)),
    explode(',', $rawAllowed)
));

if ($subdomain !== '') {
    $hosts[] = strtolower($subdomain);
}

$hosts = array_values(array_unique($hosts));

return [
    'enabled' => filter_var(env('WA_BOT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'subdomain' => $subdomain,
    'allowed_hosts' => $hosts,
    'graph_api_version' => trim((string) env('WA_BOT_GRAPH_VERSION', 'v21.0')),
    'graph_api_base' => 'https://graph.facebook.com',
];
