@extends('layouts.app', ['title' => $repository->exists ? $repository->name : __('Add repository')])

@section('content')
    <h1>{{ $repository->exists ? __('Edit :name', ['name' => $repository->name]) : __('Add repository') }}</h1>

    <form method="post" class="form"
          action="{{ $repository->exists ? route('admin.repositories.update', $repository) : route('admin.repositories.store') }}">
        @csrf
        @if ($repository->exists) @method('put') @endif

        @if ($errors->any())
            <div class="error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <label>{{ __('Name') }}
            <input name="name" value="{{ old('name', $repository->name) }}" required>
        </label>
        <label>{{ __('Slug (URL)') }}
            <input name="slug" value="{{ old('slug', $repository->slug) }}" placeholder="{{ __('derived from the name') }}">
        </label>
        <label>{{ __('Description') }}
            <textarea name="description" rows="2">{{ old('description', $repository->description) }}</textarea>
        </label>

        <fieldset>
            <legend>{{ __('Source') }}</legend>
            <label>{{ __('Type') }}
                <select name="source_type">
                    @foreach (App\Enums\SourceType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('source_type', $repository->source_type?->value ?? 'local') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('Source') }}
                <input name="source" value="{{ old('source', $repository->source) }}" required
                       placeholder="/www/htdocs/w0xxxxxx/git/notes.git · https://git.example.org/notes.git · owner/repo">
            </label>
            <label>{{ __('Branch') }}
                <input name="branch" value="{{ old('branch', $repository->branch) }}" required>
            </label>
            <label>{{ __('Sub folder (optional)') }}
                <input name="docs_path" value="{{ old('docs_path', $repository->docs_path) }}" placeholder="docs">
            </label>
            <label>{{ __('Access token (private GitHub/https repositories)') }}
                <input name="access_token" type="password" autocomplete="off"
                       placeholder="{{ $repository->access_token ? __('stored – leave empty to keep, "-" to remove') : '' }}">
            </label>
        </fieldset>

        <fieldset>
            <legend>{{ __('Access') }}</legend>
            @foreach (App\Enums\Visibility::cases() as $visibility)
                <label class="checkbox">
                    <input type="radio" name="visibility" value="{{ $visibility->value }}"
                        @checked(old('visibility', $repository->visibility?->value ?? 'private') === $visibility->value)>
                    {{ $visibility->label() }}
                </label>
            @endforeach
            <label>{{ __('Webhook secret') }}
                <input name="webhook_secret" autocomplete="off"
                       placeholder="{{ $repository->webhook_secret ? __('stored – leave empty to keep, "-" to remove') : __('empty = webhook disabled, e.g. :example', ['example' => $suggestedSecret]) }}">
            </label>
        </fieldset>

        <button type="submit">{{ __('Save') }}</button>
    </form>

    @if ($repository->exists)
        <form method="post" action="{{ route('admin.repositories.destroy', $repository) }}" class="danger-zone"
              onsubmit="return confirm(@js(__('Delete repository and all snapshots?')))">
            @csrf @method('delete')
            <button type="submit" class="danger">{{ __('Delete repository') }}</button>
        </form>
    @endif
@endsection
