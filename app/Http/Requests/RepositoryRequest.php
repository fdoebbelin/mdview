<?php

namespace App\Http\Requests;

use App\Enums\SourceType;
use App\Enums\Visibility;
use App\Models\Repository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class RepositoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Repository::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->filled('slug') ? str($this->input('slug'))->slug()->toString() : str($this->input('name'))->slug()->toString(),
            'docs_path' => trim((string) $this->input('docs_path'), '/ '),
            'branch' => trim((string) $this->input('branch')) ?: 'main',
        ]);
    }

    public function rules(): array
    {
        /** @var Repository|null $repository */
        $repository = $this->route('repository');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'alpha_dash', 'max:255', Rule::unique('repositories', 'slug')->ignore($repository)],
            'description' => ['nullable', 'string', 'max:2000'],
            'source_type' => ['required', new Enum(SourceType::class)],
            'source' => ['required', 'string', 'max:1024'],
            'branch' => ['required', 'string', 'max:255', 'regex:~^[\w./-]+$~', 'not_regex:~(^-|\.\.)~'],
            'docs_path' => ['nullable', 'string', 'max:255', 'not_regex:~(^|/)\.~'],
            'visibility' => ['required', new Enum(Visibility::class)],
            // empty = keep the stored value; "-" = remove it
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            'access_token' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Validated data, with secrets only included when they were changed.
     */
    public function repositoryData(): array
    {
        $data = $this->safe()->except(['webhook_secret', 'access_token']);
        $data['docs_path'] ??= '';

        foreach (['webhook_secret', 'access_token'] as $field) {
            $value = $this->validated($field);
            if ($value === '-') {
                $data[$field] = null;
            } elseif (filled($value)) {
                $data[$field] = $value;
            }
        }

        return $data;
    }
}
