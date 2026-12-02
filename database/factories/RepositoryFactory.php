<?php

namespace Database\Factories;

use App\Enums\SourceType;
use App\Enums\Visibility;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Repository>
 */
class RepositoryFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'source_type' => SourceType::Local,
            'source' => '/tmp/'.Str::slug($name).'.git',
            'branch' => 'main',
            'docs_path' => '',
            'visibility' => Visibility::Public,
        ];
    }

    public function private(): static
    {
        return $this->state(fn () => ['visibility' => Visibility::Private]);
    }

    public function withWebhookSecret(string $secret = 'test-secret'): static
    {
        return $this->state(fn () => ['webhook_secret' => $secret]);
    }
}
