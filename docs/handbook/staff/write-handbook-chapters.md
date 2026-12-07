---
book: staff
slug: write-handbook-chapters
title: Write handbook chapters
area: Handbook
sort_order: 900
status: published
summary: Add, edit, publish and restore handbook chapters, and link them to pages. Super admin only.
---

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
