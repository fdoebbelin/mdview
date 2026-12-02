<?php

namespace App\Support;

use DateTimeInterface;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Splits YAML front matter (Obsidian "properties") from a Markdown document.
 */
final class FrontMatter
{
    /**
     * @return array{0: array<string, mixed>, 1: string, 2: string|null} [data, body, raw YAML]
     */
    public static function split(string $markdown): array
    {
        $markdown = preg_replace('/^\xEF\xBB\xBF/', '', $markdown) ?? $markdown;

        if (! preg_match('/\A---\r?\n(.*?)\r?\n---[ \t]*(?:\r?\n|\z)/s', $markdown, $m)) {
            return [[], $markdown, null];
        }

        $body = substr($markdown, strlen($m[0]));

        try {
            $data = Yaml::parse($m[1], Yaml::PARSE_DATETIME);
        } catch (ParseException) {
            $data = null;
        }

        // Invalid or scalar YAML: keep the raw text so it can still be shown.
        return [is_array($data) ? self::normalize($data) : [], $body, $m[1]];
    }

    /**
     * Reduce parsed YAML to scalars and arrays.
     *
     * The data ends up in the render cache, which does not unserialize
     * objects (cache.serializable_classes = false). Dates therefore become
     * strings: "Y-m-d", or "Y-m-d H:i" when a time was given.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private static function normalize(array $data): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            is_array($value) => self::normalize($value),
            $value instanceof DateTimeInterface => $value->format($value->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i'),
            is_object($value) => null,
            default => $value,
        }, $data);
    }

    /**
     * Title from "title" property, otherwise the first level-1 heading.
     */
    public static function title(array $data, string $body): ?string
    {
        if (isset($data['title']) && is_scalar($data['title']) && trim((string) $data['title']) !== '') {
            return trim((string) $data['title']);
        }

        if (preg_match('/^#[ \t]+(.+?)[ \t#]*$/m', $body, $m)) {
            return trim($m[1]);
        }

        return null;
    }
}
