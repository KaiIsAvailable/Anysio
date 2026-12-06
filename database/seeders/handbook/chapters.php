<?php

/*
 * Starter handbook chapters, one file per module in chapters/. HandbookSeeder saves each
 * one as a draft, unless the entry sets 'status' => 'published'. Only mark a chapter
 * published once it has been checked against the screen.
 *
 * Each entry: book (staff|management), slug, title, area, sort_order, summary,
 * sections (## heading id => page routes for the help button), routes (pages the whole
 * chapter explains), optional status, and body (Markdown).
 */

$files = glob(__DIR__.'/chapters/*.php');
sort($files);

return array_merge(...array_map(fn (string $file) => require $file, $files));
