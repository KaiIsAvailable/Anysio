<?php

// Owners module: owner list, add, details, edit and bulk edit.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'add-an-owner', 'title' => 'Add an owner', 'area' => 'Owners', 'sort_order' => 510,
        'summary' => 'Create an owner with their contact, company and bank details.',
        'sections' => [['heading' => 'open-the-owner-form', 'routes' => ['admin.owners.create']]],
        'routes' => [],
        'body' => <<<'MD'
Add an owner before you add the properties or units they own. Each owner gets their own login.

To add many owners at once, use [Bulk edit owners](handbook:staff/bulk-edit-owners).

## Open the owner form

1. In the top menu, open **People → Owners**.
2. Click **Add New Owner**.

## Owner details

1. Enter the **Full Name**.
2. Enter the owner's **Email Address**. This is their login. If they have no email, tick **Generate Random**: Anysio makes up an email and a temporary password.
3. Optionally enter:
   - **IC Number**: 12 digits, without spaces or dashes
   - **Primary Phone Number**, such as 0123456789
   - **Gender**
4. Fill in the **Owner Address**, **Postcode**, **City** and **State**.

![The Create New Owner form](owner-form.png)

## More phone numbers

Under **Additional Phone Numbers**, click **+ Add Phone Number** for each extra number. You can add a name and relationship, for example a family member who handles the property. Click **Remove** to take one away.

## Company and bank account

Both parts are optional. Leave them empty if they don't apply.

- **Company Information (Optional)**: enter the **Company Name** first, then the **SSM Number (Old)**, **SSM Number (New)**, **Company Address**, **Company Phone** and **Company Email**. You can upload a **Company Logo** and the **SSM Certificate** (up to 2 MB each).
- **Bank Account (Optional)**: enter the **Bank Name**, **Account Holder Name** and **Account Number**. **Bank Code** is optional.

## Save

Click **Save Owner**. The owner now appears in the owner list and can be chosen on properties and units.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'update-owner-details', 'title' => 'Find and update an owner', 'area' => 'Owners', 'sort_order' => 512,
        'summary' => 'Find an owner, see what they own, change their details or deactivate them.',
        'sections' => [
            ['heading' => 'find-an-owner', 'routes' => ['admin.owners.index']],
            ['heading' => 'open-an-owner', 'routes' => ['admin.owners.show', 'admin.owners.company-certificate']],
            ['heading' => 'edit-an-owner', 'routes' => ['admin.owners.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
## Find an owner

1. In the top menu, open **People → Owners**.
2. Search by the owner's name.
3. Click a column title, such as **Owner Details** or **Joined Date**, to sort by it.

The list shows each owner's company or IC, contact details, address and status.

## Open an owner

Click the owner's row. **Owner Details** shows:

- **Identity**: the **IC / Passport Number**
- **Contact & Identity**: the **Primary Phone Number**, **Additional Phone Numbers** and **Gender**
- **System Info**: the **Joined Date**, the owner's **Wallet Balance** and their **Outstanding Owner Invoices**
- **Company Details**, with the logo and SSM certificate if uploaded
- **Bank Details**, showing only the last 4 digits of the account number
- **Property / Unit / Room**: everything this owner owns. Click one to open it.

## Edit an owner

1. On **Owner Details**, click **Edit Owner**. You can also click the pencil icon on the owner list.
2. Change the details. The form has the same parts as when the owner was added.
3. To keep the current bank account number, leave **Account Number** empty. To keep the current logo or certificate, don't choose a new file.
4. Click **Save Owner**.

## Deactivate an owner

Click **Delete** on **Owner Details**, or the deactivate icon on the owner list, and confirm. The owner is marked **inactive** and can no longer sign in. Their properties, leases and records are kept.

To bring them back, click the restore icon on the owner list.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'bulk-edit-owners', 'title' => 'Bulk edit owners', 'area' => 'Owners', 'sort_order' => 515,
        'summary' => 'Add, change or deactivate many owners in one spreadsheet.',
        'sections' => [['heading' => 'open-bulk-edit', 'routes' => ['admin.owners.bulk-edit', 'admin.owners.bulk-file']]],
        'routes' => [],
        'body' => <<<'MD'
**Bulk Edit** shows your owners as a spreadsheet, so you can add or change many at once and save them together.

## Open Bulk Edit

1. In the top menu, open **People → Owners**.
2. Click **Bulk Edit**.

Owners load 50 at a time as you scroll.

## Columns

| Group | Columns |
|---|---|
| Owner | **Full Name** (required), **Login Email**, **IC Number**, **Owner Phone**, **Gender** |
| Owner Address | **Owner Address**, **Postcode**, **City**, **State** |
| Company (Optional) | Company name, SSM numbers, phone, email, address and files |
| Bank Account (Optional) | **Bank Name**, **Bank Code**, **Account Holder**, **Account Number** |

## Change owners

- Click a cell and type. Use the arrow keys to move between cells.
- To add or change extra phone numbers, click the owner's phone cell. A list of **Owner Phone Numbers** opens. Click a number to edit it.
- A yellow cell means the same data was found in another record, such as a shared phone number. Owners may share a phone number, so check it and carry on if it's correct.

## Add owners

Type into the empty row at the bottom. If you leave **Login Email** blank, Anysio makes one up for a new owner.

## Deactivate owners

Click **Remove** on a row, or **Undo** to keep it. When you save, the owner is marked inactive. Their records are kept.

## Save

1. Click **Save Changes**. A window shows the progress.
2. You can click **Continue in background** and keep working.

All changes are saved together. If one row fails, nothing is saved and the errors are shown in the grid. Up to 1,000 changed rows can be saved at once. **Discard Changes** throws away everything you changed.

## If you leave the page

Your unsaved changes are kept as a draft in this browser tab. Bank account numbers and files are never kept in the draft. Re-enter them when you come back: the cell shows **Re-enter unsaved number** or **Reselect**.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-owners', 'title' => 'Owners overview', 'area' => 'Owners', 'sort_order' => 510,
        'summary' => 'Who owners are in Anysio, what is kept about them and the rules for adding and removing them.',
        'sections' => [], 'routes' => ['admin.owners.*'],
        'body' => <<<'MD'
Owners are the people or companies who own the properties, units and rooms you manage. Each owner has their own login.

Step by step: [Add an owner](handbook:staff/add-an-owner), [Find and update an owner](handbook:staff/update-owner-details), [Bulk edit owners](handbook:staff/bulk-edit-owners).

## What is kept about an owner

| Part | Required | Notes |
|---|---|---|
| Name and login email | Name yes. Email can be generated | The email is the owner's login |
| IC number | No | 12 digits, unique within your account. Another account may use the same IC |
| Phone numbers | No | One primary and any number of additional numbers. Owners may share a number |
| Address | No | Separate from the company address |
| Company | No | A company name is required once any company detail is entered |
| Bank account | No | Bank name, holder and number are required once any bank detail is entered |

## Ownership

A property or unit has one primary owner and can have co-owners. Rooms follow their unit's owner. See [Properties overview](handbook:management/overview-properties).

## Money

- Each owner has a **wallet**. Its balance shows on **Owner Details**.
- If your account bills owners, for example a monthly management fee, those invoices appear under **Outstanding Owner Invoices** and on each property's invoice list. See [Invoices overview](handbook:management/overview-invoices).

## Deactivating

Deleting an owner only marks their login **inactive**: they can't sign in, but their profile, company, bank, properties and leases are kept. Restoring makes them active again.

## Owner portal

When an owner signs in, they see their own **Owner Dashboard** instead of the staff pages. The handbook isn't shown to owners.

## Permissions

The **Owner** module has: tab, create, edit, bulk edit, delete and show. Bulk Edit also needs create or edit. Staff only see owners in their own management account.
MD,
    ],
];
