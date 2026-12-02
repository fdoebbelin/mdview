<?php

namespace App\Http\Controllers;

use App\Enums\SyncTrigger;
use App\Jobs\SyncRepositoryJob;
use App\Models\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /webhooks/{repository}
 *
 * Accepted authentications (the repository's webhook secret):
 *  - GitHub:          X-Hub-Signature-256: sha256=<hmac>
 *  - Gitea / Forgejo: X-Gitea-Signature / X-Forgejo-Signature: <hmac>
 *  - Anything else:   X-Mdview-Token: <secret>   (e.g. curl from a hook)
 */
class WebhookController extends Controller
{
    public function __invoke(Request $request, Repository $repository): JsonResponse
    {
        $secret = $repository->webhook_secret;
        abort_if(blank($secret), 404);
        abort_unless($this->authenticated($request, $secret), 403, 'Invalid signature.');

        if ($request->header('X-GitHub-Event') === 'ping') {
            return response()->json(['status' => 'pong']);
        }

        $ref = $request->input('ref');
        if (is_string($ref) && $ref !== 'refs/heads/'.$repository->branch) {
            return response()->json(['status' => 'ignored', 'reason' => "ref $ref is not the configured branch"], 202);
        }

        SyncRepositoryJob::dispatchFor($repository, SyncTrigger::Webhook);

        return response()->json(['status' => 'accepted'], 202);
    }

    private function authenticated(Request $request, string $secret): bool
    {
        $payload = $request->getContent();
        $hmac = hash_hmac('sha256', $payload, $secret);

        if ($signature = $request->header('X-Hub-Signature-256')) {
            return hash_equals('sha256='.$hmac, $signature);
        }

        if ($signature = $request->header('X-Gitea-Signature') ?? $request->header('X-Forgejo-Signature')) {
            return hash_equals($hmac, $signature);
        }

        if ($token = $request->header('X-Mdview-Token')) {
            return hash_equals($secret, $token);
        }

        return false;
    }
}
