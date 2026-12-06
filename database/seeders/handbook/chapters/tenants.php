<?php

// Tenants module: tenant list, add, details, edit and bulk edit.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'add-a-tenant', 'title' => 'Add a tenant', 'area' => 'Tenants', 'sort_order' => 500,
        'summary' => 'Create a tenant, either a person or a company, before you create their lease.',
        'sections' => [['heading' => 'open-the-tenant-form', 'routes' => ['admin.tenants.create']]],
        'routes' => [],
        'body' => <<<'MD'
Add the tenant before you create their lease. Each tenant gets a login to see their invoices and send service requests.

To add many tenants at once, use [Bulk edit tenants](handbook:staff/bulk-edit-tenants).

## Open the tenant form

1. In the top menu, open **People → Tenants**.
2. Click **Add New Tenant**.

## Tenant details

1. Choose the **Tenant Type**: **Individual** or **Corporate**.
2. Enter the **Full Name**. For a company, this is the company name.
3. Enter the **Login Email Address**. If you don't know it, tick **Generate Random**.
4. Enter the **Tenant Phone**, such as 0123456789.

![The Create Tenant form](tenant-form.png)

## Individual tenant

1. Under **Identity Document**, choose **IC (Malaysian)** or **Passport (Non-Malaysian)**.
2. Enter the **IC Number** (12 digits) or the **Passport Number** and **Nationality**.
3. Optionally choose the **Gender** and enter the **Occupation**.
4. Upload the **IC Photo**: an image or PDF, up to 2 MB.

## Corporate tenant

Under **Company Details**, enter the **Company Name**, **SSM Old Number**, **SSM New Number**, **Company Address**, **Company Phone** and **Company Email**. Upload the **Company Logo** and **SSM Certificate** if you have them (up to 2 MB each).

## Bank account

The **Bank Account** part is used to pay back deposits. It only appears if your role may change bank details. Enter the **Bank Name**, **Bank Code**, **Account Holder Name** and **Account Number**.

## Emergency contacts

Click **+ Add Contact** for each emergency contact, and enter their name, relationship and phone.

## Save

Click **Save Tenant**. If something must be corrected, the form lists it at the top.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'update-tenant-details', 'title' => 'Find and update a tenant', 'area' => 'Tenants', 'sort_order' => 502,
        'summary' => 'Find a tenant, see their leases and documents, change their details or deactivate them.',
        'sections' => [
            ['heading' => 'find-a-tenant', 'routes' => ['admin.tenants.index']],
            ['heading' => 'open-a-tenant', 'routes' => ['admin.tenants.show']],
            ['heading' => 'view-their-documents', 'routes' => ['admin.tenants.view-ic']],
            ['heading' => 'edit-a-tenant', 'routes' => ['admin.tenants.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
## Find a tenant

1. In the top menu, open **People → Tenants**.
2. Search by the tenant's name.
3. Click **Tenant Details**, **Contact Info** or **Joined Date** to sort by that column.

The list shows each tenant's contact details, IC, passport or SSM number, emergency contacts and whether their document is uploaded. **Verified** or **Unverified** shows whether the tenant has confirmed their email. **Corporate Tenant** marks a company.

## Open a tenant

Click the tenant's row. **Tenant Details** shows:

- their details and **Joined Date**
- **Emergency Contacts**
- **Company Details**, for a company
- **Bank Details**, showing only the last 4 digits of the account number
- **Lease Agreements**: every lease of this tenant. Click one to open it.

![The Tenant Details page](tenant-details.png)

## View their documents

Click **IC/Pass Uploaded** or **SSM Uploaded** on the tenant list to open the document. The page shows the image or PDF. **Missing** means nothing has been uploaded yet.

## Edit a tenant

1. On **Tenant Details**, click **Edit Tenant**. You can also click the pencil icon on the tenant list.
2. Change the details. The form has the same parts as when the tenant was added.
3. To replace the IC photo or SSM certificate, choose a new file. Otherwise the current one is kept.
4. Click **Save Tenant**.

**Bank Account** only appears if your role may change bank details.

## Deactivate a tenant

Click **Delete** on **Tenant Details**, or the bin icon on the tenant list, and confirm. The tenant is marked **inactive**. Their records and leases are kept.

You can't do this while the tenant has a lease that is running, has ended without checkout, or is waiting for its refund to be paid. Check the tenant out and finish the refund, or cancel the lease, first.

End or check out their lease first. See [Check out a tenant](handbook:staff/check-out-a-tenant).
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'bulk-edit-tenants', 'title' => 'Bulk edit tenants', 'area' => 'Tenants', 'sort_order' => 505,
        'summary' => 'Add or change many tenants, with their emergency contacts, in one spreadsheet.',
        'sections' => [['heading' => 'open-bulk-edit', 'routes' => ['admin.tenants.bulk-edit', 'admin.tenants.bulk-file']]],
        'routes' => [],
        'body' => <<<'MD'
**Bulk Edit** shows your tenants as a spreadsheet, so you can add or change many at once and save them together.

## Open Bulk Edit

1. In the top menu, open **People → Tenants**.
2. Click **Bulk Edit**.

## Columns

| Group | Columns |
|---|---|
| Tenant | **Full Name** (required), **Login Email**, **Type**, **Tenant Phone**, **IC Number**, **Passport**, **Nationality**, gender, occupation and document |
| Company | Company name, SSM numbers, phone, email, address and files |
| Bank Account | **Bank Name**, **Bank Code**, **Account Holder**, **Account Number**. Only shown if your role may change bank details. |
| Emergency Contacts | **Contact Name**, **Relationship**, **Contact Phone** |

## Change tenants

- Click a cell and type. Use the arrow keys to move between cells.
- To edit a tenant's emergency contacts, click their contact cell. The list of **Emergency Contacts** opens. Click one to edit it.
- To replace a file, click **Change** and choose the new file. The current file is kept if you don't.
- A yellow cell means the same data was found in another record. Check it before you save.

## Add tenants

Type into the empty row at the bottom. A new row appears under it each time.

## Remove tenants

Click **Remove** on a row, or **Undo** to keep it.

## Save

1. Click **Save Changes**. A window shows the progress.
2. You can click **Continue in background** and keep working.

All changes are saved together. If one row fails, nothing is saved and the errors are shown in the grid. **Discard Changes** throws away everything you changed.

## If you leave the page

Your unsaved changes are kept as a draft in this browser tab. Bank account numbers and files are never kept in the draft. Re-enter them when you come back: the cell shows **Re-enter unsaved number** or **Reselect**.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-tenants', 'title' => 'Tenants overview', 'area' => 'Tenants', 'sort_order' => 500,
        'summary' => 'Who tenants are in Anysio, what is kept about them and how they link to leases and money.',
        'sections' => [], 'routes' => ['admin.tenants.*'],
        'body' => <<<'MD'
Tenants are the people or companies who rent from you. Each tenant has a login to the tenant portal, where they see their leases and invoices and send service requests.

Step by step: [Add a tenant](handbook:staff/add-a-tenant), [Find and update a tenant](handbook:staff/update-tenant-details), [Bulk edit tenants](handbook:staff/bulk-edit-tenants).

## Individual and corporate

| | Individual | Corporate |
|---|---|---|
| Name | The person's name | The company name |
| Identity | IC or passport, with a photo | SSM numbers, with the SSM certificate |
| Extra | Nationality, gender, occupation | Company address, phone, email and logo |

Both can have a bank account and emergency contacts.

## How tenants link to the rest

- **Leases**: a tenant must exist before a lease can be created for them. See [Leases overview](handbook:management/overview-leases).
- **Invoices and wallet**: invoices are billed to the tenant of the lease. Overpayments go to the tenant's wallet.
- **Refunds**: the tenant's bank account is used when a deposit is paid back.
- **Service requests**: tenants report problems from their portal. See [Service requests overview](handbook:management/overview-service-requests).

## Sensitive data

- IC photos and SSM certificates are only shown to staff who may view them.
- Bank account numbers show only their last 4 digits. Only roles with **modify bank details** see and change the bank part.
- Bulk Edit never keeps bank numbers or files in its browser draft.

## Deactivating

Deleting a tenant marks them **inactive**. Their records and leases are kept. It is refused while any lease is running, ended without checkout, or checked out with the refund not yet paid.

## Permissions

The **Tenant** module has: tab, create, edit, bulk edit, delete, show, view IC and modify bank details. Bulk Edit also needs create or edit. Staff only see tenants in their own management account.
MD,
    ],
];
