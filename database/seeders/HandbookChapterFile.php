<?php

namespace Database\Seeders;

use InvalidArgumentException;

/**
 * Reads and writes handbook chapter Markdown files in docs/handbook/{book}/{slug}.md.
 * These files are the source of truth for the starter chapters that HandbookSeeder loads.
 *
 * A file starts with a small front matter block, then the chapter body:
 *
 *     ---
 *     book: staff
 *     slug: record-a-payment
 *     title: Record a payment
 *     area: Invoices
 *     sort_order: 300
 *     status: published
 *     summary: One line shown in the chapter list.
 *     routes: admin.invoices.index, admin.leases.*
 *     sections:
 *       - record-the-payment: admin.invoices.index#modal:record-payment
 *     ---
 *
 * routes and each section's routes are comma separated. status is optional
 * (published or draft; draft when missing). Only these keys are read, so no
 * YAML library is needed in production.
 */
final class HandbookChapterFile
{
    private const SCALARS = ['book', 'slug', 'title', 'area', 'sort_order', 'status', 'summary'];
    private const REQUIRED = ['book', 'slug', 'title', 'area', 'sort_order', 'summary'];

    /** Every chapter under $directory ({book}/{slug}.md), sorted by path. */
    public static function loadAll(string $directory): array
    {
        $files = glob(rtrim($directory, '/\\').'/*/*.md') ?: [];
        sort($files);

        return array_map(function (string $file) {
            $chapter = self::parse(file_get_contents($file), $file);
            if ($chapter['book'].'/'.$chapter['slug'] !== basename(dirname($file)).'/'.basename($file, '.md')) {
                throw new InvalidArgumentException("{$file}: the folder and file name must be {book}/{slug}.md.");
            }

            return $chapter;
        }, $files);
    }

    public static function parse(string $text, string $source = 'chapter'): array
    {
        $text = str_replace("\r\n", "\n", $text);
        if (!preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $text, $match)) {
            throw new InvalidArgumentException("{$source}: missing front matter between --- lines.");
        }

        $chapter = ['sections' => [], 'routes' => []];
        $inSections = false;
        foreach (explode("\n", $match[1]) as $line) {
            if (trim($line) === '') continue;

            if ($inSections && preg_match('/^\s+-\s*([^:]+):\s*(.*)$/', $line, $item)) {
                $chapter['sections'][] = ['heading' => trim($item[1]), 'routes' => self::list($item[2])];
                continue;
            }
            if (!preg_match('/^([a-z_]+):\s*(.*)$/', $line, $pair)) {
                throw new InvalidArgumentException("{$source}: can't read front matter line \"{$line}\".");
            }

            [, $key, $value] = $pair;
            $inSections = $key === 'sections';
            match (true) {
                $inSections => null,
                $key === 'routes' => $chapter['routes'] = self::list($value),
                in_array($key, self::SCALARS, true) => $chapter[$key] = trim($value),
                default => throw new InvalidArgumentException("{$source}: unknown front matter key \"{$key}\"."),
            };
        }

        foreach (self::REQUIRED as $key) {
            if (($chapter[$key] ?? '') === '') throw new InvalidArgumentException("{$source}: front matter needs \"{$key}\".");
        }
        $chapter['sort_order'] = (int) $chapter['sort_order'];
        $chapter['body'] = trim($match[2]);

        return $chapter;
    }

    /** The file text for a chapter array, the reverse of parse(). */
    public static function render(array $chapter): string
    {
        $lines = ['---'];
        foreach (self::SCALARS as $key) {
            if (isset($chapter[$key]) && $chapter[$key] !== '') $lines[] = "{$key}: {$chapter[$key]}";
        }
        if ($chapter['routes'] ?? []) $lines[] = 'routes: '.implode(', ', $chapter['routes']);
        if ($chapter['sections'] ?? []) {
            $lines[] = 'sections:';
            foreach ($chapter['sections'] as $section) {
                $lines[] = "  - {$section['heading']}: ".implode(', ', $section['routes']);
            }
        }
        $lines[] = '---';

        return implode("\n", $lines)."\n\n".trim($chapter['body'])."\n";
    }

    private static function list(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'));
    }
}
