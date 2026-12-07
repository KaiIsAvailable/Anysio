<?php

/*
 * Starter handbook chapters. The source of truth is the Markdown files in
 * docs/handbook/{book}/{slug}.md, one file per chapter (format: HandbookChapterFile).
 * HandbookSeeder saves each one as a draft, unless its front matter says
 * status: published.
 */

use Database\Seeders\HandbookChapterFile;

return HandbookChapterFile::loadAll(base_path('docs/handbook'));
