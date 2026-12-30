<?php

namespace App\Http\Controllers\WaBot;

use App\Http\Controllers\Controller;
use App\Models\WaBotConfig;
use App\Services\WaBot\WaBotEngineService;
use App\Services\WaBot\WhatsAppCloudApiClient;
use Illuminate\Http\Request;

class WaBotWebhookController extends Controller
{
    public function __construct(
        protected WaBotEngineService $engine,
        protected WhatsAppCloudApiClient $cloudClient
    ) {
    }

    /**
     * Verifikasi Webhook GET oleh Meta WhatsApp Business Cloud API.
     */
    public function verify(Request $request)
    {
        $config = WaBotConfig::current();
        $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode', ''));
        $token = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token', ''));
        $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge', ''));

        if ($mode === 'subscribe' && $token !== '' && hash_equals((string) $config->verify_token, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * Penerima Webhook POST dari Meta WhatsApp Cloud API.
     */
    public function receive(Request $request)
    {
        $config = WaBotConfig::current();
        $rawBody = $request->getContent();
        $sig = $request->header('X-Hub-Signature-256');

        if (!$this->cloudClient->verifySignature($rawBody, $sig, $config->app_secret)) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }

        $payload = $request->json()->all();
        $processed = [];

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $messages = (array) ($change['value']['messages'] ?? []);
                foreach ($messages as $msg) {
                    $from = (string) ($msg['from'] ?? '');
                    $msgId = isset($msg['id']) ? (string) $msg['id'] : null;
                    $type = (string) ($msg['type'] ?? 'text');
                    $text = '';
                    $actionId = null;

                    if ($type === 'text') {
                        $text = (string) ($msg['text']['body'] ?? '');
                    } elseif ($type === 'interactive') {
                        $interactive = (array) ($msg['interactive'] ?? []);
                        if (($interactive['type'] ?? '') === 'button_reply') {
                            $actionId = (string) ($interactive['button_reply']['id'] ?? '');
                            $text = (string) ($interactive['button_reply']['title'] ?? $actionId);
                        } elseif (($interactive['type'] ?? '') === 'list_reply') {
                            $actionId = (string) ($interactive['list_reply']['id'] ?? '');
                            $text = (string) ($interactive['list_reply']['title'] ?? $actionId);
                        }
                    } elseif ($type === 'button') {
                        $actionId = (string) ($msg['button']['payload'] ?? '');
                        $text = (string) ($msg['button']['text'] ?? $actionId);
                    }

                    if ($from === '' || ($text === '' && $actionId === null)) {
                        continue;
                    }

                    $res = $this->engine->handleIncoming($from, $text, $actionId, 'cloud_api', $msgId);
                    $processed[] = [
                        'from' => $from,
                        'intent' => $res['intent'],
                        'reference_type' => $res['reference_type'],
                        'reference_id' => $res['reference_id'],
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'processed_count' => count($processed),
            'processed' => $processed,
        ], 200);
    }

    public function health(Request $request)
    {
        $config = WaBotConfig::current();
        $prefix = trim((string) config('wabot.prefix', 'wa-bot'), '/') ?: 'wa-bot';

        return response()->json([
            'status' => 'ok',
            'host' => $request->getHost(),
            'prefix' => $prefix,
            'portal_url' => url($prefix),
            'is_active' => $config->is_active,
            'mode' => $config->mode,
            'graph_api_version' => config('wabot.graph_api_version'),
        ]);
    }
}
