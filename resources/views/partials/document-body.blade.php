{{-- $document (App\Markdown\RenderedDocument) --}}
@if ($document->rawFrontMatter !== null)
    <details class="properties">
        <summary>{{ __('Properties') }}</summary>
        @if ($document->frontMatter)
            <dl>
                @foreach ($document->frontMatter as $key => $value)
                    <dt>{{ $key }}</dt>
                    <dd>
                        @if (is_array($value))
                            {{ collect($value)->map(fn ($v) => is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE))->implode(', ') }}
                        @elseif ($value instanceof DateTimeInterface)
                            {{ $value->format('Y-m-d') }}
                        @elseif (is_bool($value))
                            {{ $value ? '✓' : '✗' }}
                        @else
                            {{ $value }}
                        @endif
                    </dd>
                @endforeach
            </dl>
        @else
            <pre>{{ $document->rawFrontMatter }}</pre>
        @endif
    </details>
@endif

<article class="markdown">
    {!! $document->html !!}
</article>

@if ($document->usesMermaid && config('mdview.mermaid.enabled'))
    @push('scripts')
        <script type="module">
            import mermaid from @json(config('mdview.mermaid.url'));
            const dark = document.documentElement.dataset.theme === 'dark'
                || (!document.documentElement.dataset.theme && matchMedia('(prefers-color-scheme: dark)').matches);
            mermaid.initialize({ startOnLoad: true, securityLevel: 'strict', theme: dark ? 'dark' : 'default' });
        </script>
    @endpush
@endif
