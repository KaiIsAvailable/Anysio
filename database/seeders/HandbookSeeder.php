<?php

namespace Database\Seeders;

use App\Enums\HandbookBook;
use App\Models\{HandbookChapter, HandbookChapterRevision};
use Illuminate\Database\Seeder;

/**
 * Sample handbook chapters, saved as drafts for a super admin to check and publish.
 * Existing chapters with the same book and slug are left untouched.
 */
class HandbookSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->chapters() as $data) {
            $exists = HandbookChapter::withTrashed()->where('book', $data['book'])->where('slug', $data['slug'])->exists();
            if ($exists) continue;

            $chapter = HandbookChapter::create($data + ['status' => HandbookChapter::STATUS_DRAFT]);
            HandbookChapterRevision::create(['handbook_chapter_id' => $chapter->id, 'data' => $chapter->snapshot()]);
        }
    }

    private function chapters(): array
    {
        return [
            [
                'book' => HandbookBook::STAFF->value,
                'slug' => 'use-the-handbook',
                'title' => 'Use the handbook',
                'area' => 'Getting started',
                'sort_order' => 100,
                'summary' => 'Find help for the page you are on, or search the whole handbook.',
                'body' => <<<'MD'
The handbook explains how to do your work in Anysio, step by step.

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
MD,
                'sections' => [],
                'routes' => [],
            ],
            [
                'book' => HandbookBook::STAFF->value,
                'slug' => 'record-a-payment',
                'title' => 'Record a payment',
                'area' => 'Billing',
                'sort_order' => 200,
                'summary' => 'Record money a tenant has paid against an open invoice.',
                'body' => <<<'MD'
Recording a payment updates the invoice in Anysio. It does not collect money from the tenant.

## Find the invoice

1. In the top menu, open **Billing → Invoices**.
2. Search for the tenant name or the invoice number.

**Record Payment** appears only on invoices that still have a balance to pay.

## Enter the payment

1. Click **Record Payment** on the invoice.
2. Choose the **Payment Method**.
3. Enter the **Amount Paid (RM)** and the **Payment Date**.
4. Fill in the reference the payment method asks for, such as the **Reference Number (Ref ID)** or **Cheque Number**.
5. Add **Remarks** if your team needs a note.
6. Check the **Payment Breakdown**, then click **Confirm Payment**.

If the amount is more than the balance, the extra goes to the tenant's wallet. Anysio may use it for the lease's other unpaid invoices.

## Penalty and processing fee

If the invoice has a late penalty or a processing fee, the payment window shows it. Depending on your role, you can change or remove it before you confirm.

## Void an invoice

1. Click **Void** on the invoice.
2. Enter the **Reason for Voiding** and confirm.

A void invoice stays in the list, crossed out, so the history is kept.
MD,
                'sections' => [
                    ['heading' => 'find-the-invoice', 'routes' => ['admin.invoices.index']],
                ],
                'routes' => [],
            ],
            [
                'book' => HandbookBook::MANAGEMENT->value,
                'slug' => 'overview-invoices',
                'title' => 'Invoices overview',
                'area' => 'Billing',
                'sort_order' => 200,
                'summary' => 'How invoices are made, paid and corrected in Anysio.',
                'body' => <<<'MD'
The Invoices module lists every invoice for your leases: rent, deposits, utilities and manual charges. Staff use it to follow up balances and record payments.

## Where invoices come from

- **Leases** create the first invoices and the recurring ones, based on the lease charges and the recurring invoice settings.
- **Utilities** create invoices from meter readings.
- Staff can add a **manual invoice** to a lease.

## Payments and balances

- Each payment recorded reduces the invoice balance.
- An overpayment is kept in the tenant's wallet.
- Step by step: [Record a payment](handbook:staff/record-a-payment).

## Pages

| Page | What it is for |
|---|---|
| Invoices list | Search, filter and act on invoices |
| Invoice | One invoice with its payments and receipts |
MD,
                'sections' => [],
                'routes' => ['admin.invoices.*'],
            ],
        ];
    }
}
