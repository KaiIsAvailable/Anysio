<?php

// Handbook module: reading the handbook and writing chapters.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'use-the-handbook', 'title' => 'Use the handbook', 'area' => 'Getting started', 'sort_order' => 100,
        'summary' => 'Find help for the page you are on, or search the whole handbook.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
The handbook explains how to do your work in Anysio. It has two books:

- the **Staff Manual**: step-by-step tasks;
- the **Management Guide**: how each module works and how the modules connect.

## Open help for this page

1. Click the **book icon** in the top bar, next to the notifications bell.
2. A panel opens on the right, at the part of the handbook that explains the page you are on.
3. The page underneath stays as it is, so a form you have started keeps what you typed.

If no chapter explains the page yet, the panel shows a search instead.

## Search the handbook

1. Type a few words in **Search the whole handbook**, such as a button or document name.
2. Results show every part of a chapter that contains all your words.
3. Click a result to open it.

## Read a whole chapter

- In the panel, click **Open in Handbook** to open the chapter as a full page.
- Or click **Handbook** in the top menu to browse every chapter by area.
- Use the switch at the top to change between the **Staff Manual** and the **Management Guide**.
- On a chapter, the list of headings jumps to each part.

Only published chapters are shown. Tenants and owners don't see the handbook.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'write-handbook-chapters', 'title' => 'Write handbook chapters', 'area' => 'Handbook', 'sort_order' => 900,
        'summary' => 'Add, edit, publish and restore handbook chapters, and link them to pages. Super admin only.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Only the super admin can change the handbook.

## Find a chapter

1. In the top menu, open **Administration → Handbook Chapters**.
2. Search by title, area or slug. Click **Filters** to show one **Book**.

The top shows the number of **Published chapters**, **Drafts** and **Pages with help**. Click **See pages without help** for the pages that no chapter explains yet.

A chapter marked **Needs fixing** has a broken heading, page name, link or picture. Point at it to see what is wrong.

Each chapter has **Preview**, **Edit**, **History** and delete. **Open Handbook** shows what readers see.

## Write a chapter

1. Click **New Chapter**, or **Edit** on a chapter. Readers also see **Edit chapter** on a chapter page when you are signed in as super admin.
2. Enter the **Title**, choose the **Book**, and enter the **Slug (web address)**, **Area**, **Order** and **Summary**.
3. Write the **Content (Markdown)**:
   - `##` and `###` start sections;
   - `**bold**` for button and field names;
   - `[text](handbook:staff/record-a-payment)` links to another chapter;
   - `![text](picture.png)` shows a picture.
4. The **Preview** next to the content updates as you type.
5. Click **Save Draft**.

## Pictures

After the first save, click **Upload picture** (PNG, JPEG or WebP). Click a picture's name under **Insert** to add it to the content.

## Link a chapter to pages

This decides which chapter opens from the book icon.

- Under **Help for pages**, click **+ Map a section to a page**. Choose a **Section** (a heading of the content) and type the **Pages**, separated by commas, such as `admin.invoices.index`. The list suggests page names.
- For an overview, use **Pages this chapter explains as a whole**. A name ending in `.*` covers a whole module, such as `admin.utilities.*`.

When several chapters cover a page, a Staff Manual section is chosen first.

## Preview and publish

- **Preview** shows the chapter as readers will see it.
- **Publish** makes a draft visible to readers. On a published chapter the button is **Save & Publish**.
- **Unpublish & Save Draft** hides a published chapter again.

Links to a draft chapter don't work for readers until that chapter is published too.

## Version history

Click **History** to see every saved version, who saved it, and whether it was a draft or published. **Show text** shows its content. **Restore** copies an older version back; the chapter keeps its current published or draft state and the current text stays in the history.

## Delete and restore

Delete a chapter from the list. Readers no longer see it. Open **Deleted chapters** and click **Restore** to bring it back.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-handbook', 'title' => 'Handbook overview', 'area' => 'Handbook', 'sort_order' => 900,
        'summary' => 'Who reads the handbook, how chapters are kept up to date, and how help is linked to pages.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
The handbook is Anysio's built-in manual. It opens from the book icon on every staff-side page, at the part that explains that page.

Step by step: [Use the handbook](handbook:staff/use-the-handbook), [Write handbook chapters](handbook:staff/write-handbook-chapters).

## Who reads it

| User | Sees the handbook |
|---|---|
| Super admin, management accounts, staff | Yes, both books, published chapters only |
| Tenants and owners | No |

Only the super admin can write, publish or delete chapters.

## Two books

- **Staff Manual**: one task per chapter, in steps. It is what the book icon opens first.
- **Management Guide**: one module per chapter: what it is for, its rules, its settings and its permissions.

The two books link to each other instead of repeating the same text.

## Drafts and publishing

Every chapter is a draft until it is published. Every save keeps a version, so changes can be undone from **History**.

## Starter chapters

Anysio comes with starter chapters, loaded as drafts by the handbook seeder. The super admin checks each against the screen and publishes it. When the starter text is updated later, the seeder updates chapters that were not changed in Handbook Chapters, and keeps those that were.

## Keeping help complete

**Handbook Chapters** counts the **Pages with help** and lists the pages without. Chapters with broken links, headings, page names or pictures are marked **Needs fixing**.
MD,
    ],
];
