<?php

namespace Tests\Feature;

use App\Jobs\SyncRepositoryJob;
use App\Models\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private function postSigned(Repository $repository, array $payload, string $secret = 'test-secret', array $headers = [])
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/'.$repository->slug, [], [], [], $this->transformHeadersToServerVars([
            'Content-Type' => 'application/json',
            'X-GitHub-Event' => 'push',
            'X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $body, $secret),
            ...$headers,
        ]), $body);
    }

    public function test_valid_github_push_starts_a_sync(): void
    {
        Bus::fake();
        $repository = Repository::factory()->withWebhookSecret()->create();

        $this->postSigned($repository, ['ref' => 'refs/heads/main'])->assertStatus(202)->assertJson(['status' => 'accepted']);

        Bus::assertDispatchedAfterResponse(SyncRepositoryJob::class, fn ($job) => $job->repositoryId === $repository->id);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        Bus::fake();
        $repository = Repository::factory()->withWebhookSecret()->create();

        $this->postSigned($repository, ['ref' => 'refs/heads/main'], 'wrong-secret')->assertForbidden();

        Bus::assertNothingDispatched();
    }

    public function test_webhook_is_disabled_without_secret(): void
    {
        $repository = Repository::factory()->create();

        $this->postSigned($repository, [])->assertNotFound();
    }

    public function test_other_branches_and_ping_are_ignored(): void
    {
        Bus::fake();
        $repository = Repository::factory()->withWebhookSecret()->create();

        $this->postSigned($repository, ['ref' => 'refs/heads/feature'])->assertStatus(202)->assertJson(['status' => 'ignored']);
        $this->postSigned($repository, ['zen' => 'hi'], headers: ['X-GitHub-Event' => 'ping'])->assertOk()->assertJson(['status' => 'pong']);

        Bus::assertNothingDispatched();
    }

    public function test_plain_token_header_for_scripts(): void
    {
        Bus::fake();
        $repository = Repository::factory()->withWebhookSecret()->create();

        $this->postJson('/webhooks/'.$repository->slug, [], ['X-Mdview-Token' => 'test-secret'])->assertStatus(202);

        Bus::assertDispatchedAfterResponse(SyncRepositoryJob::class);
    }
}
