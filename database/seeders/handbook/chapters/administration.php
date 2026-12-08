<?php

// Administration: settings.

return [
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-settings', 'title' => 'Settings overview', 'area' => 'Administration', 'sort_order' => 700,
        'summary' => 'Account-wide rules for payments, leases, utilities, fees and staff access.',
        'sections' => [], 'routes' => ['admin.settings.*'],
        'body' => <<<'MD'
Settings apply to your whole account. Open them from your name at the top right, then **Settings**. You see only the tabs your role allows.

## Tabs

| Tab | What it controls |
|---|---|
| Payment | **Late Payment Penalty** (grace period, amount and maximum), **Processing Fee**, the **Payment Collection & Wallet Policy** (**Auto-pay Invoices from User Wallet**), and **Owner Auto Invoices** — see [Bill owners automatically](handbook:staff/bill-owners-automatically) |
| Lease | **Recurring Invoice Settings** (how often invoices are generated and the due date days) and the **Pending Renewal Notice Period**, when leases show PENDING ACTION |
| Utility | Water tariffs and which meters use them — see [Set up water tariffs](handbook:staff/set-up-water-tariffs) |
| Fee Types | The fees and items your account can charge — see [Set up fee types](handbook:staff/set-up-fee-types) |
| Staff Role Permissions | Staff roles and what each role can do |
| System | Notifications, early payment notices and your passkeys |

## Staff roles

Under **Staff Role Permissions**, create roles and choose what each can do. See [Set up staff roles](handbook:staff/set-up-staff-roles) and [Staff role permissions explained](handbook:management/staff-role-permissions). A staff member can only do what both your account and their role allow.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'set-up-staff-roles', 'title' => 'Set up staff roles', 'area' => 'Administration', 'sort_order' => 710,
        'summary' => 'Create a staff role, choose what it can do, and change or delete it.',
        'sections' => [['heading' => 'open-staff-role-permissions', 'routes' => ['admin.settings.user-role-permissions']]],
        'routes' => [],
        'body' => <<<'MD'
A role is a set of permissions, such as "Front desk" or "Accounts". Each staff member has one role. What every permission means is in [Staff role permissions explained](handbook:management/staff-role-permissions).

## Open Staff Role Permissions

1. Click your name at the top right, then **Settings**.
2. Open the **Staff Role Permissions** tab.

## Create a role

1. Click **Create New Role**.
2. Enter the **Role Name**.
3. Under **Assign Initial Permissions**, tick what the role may do. **Select All** ticks a whole module.
4. Click **Save Role**.

## Change a role

1. Choose the role under **Staff Role**.
2. Click **Edit Permissions**. Use **Find module...** to jump to a module.
3. Switch permissions on or off. The count shows how many are selected.
4. Click **Save Permissions**, or **Cancel** to drop the changes.

The change applies to every staff member with that role on their next click.

## Give a role to a staff member

Choose the role as **Staff Position / Role** when you add or edit the staff member. See [Add and manage staff](handbook:staff/manage-staff).

## Delete a role

Choose the role, click **Delete Role** and confirm.

## Why a permission can't be ticked

You can only give staff what your own account is allowed. A permission your account doesn't have is greyed out. Ask the platform administrator if you need it.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'staff-role-permissions', 'title' => 'Staff role permissions explained', 'area' => 'Administration', 'sort_order' => 710,
        'summary' => 'What every permission in a staff role allows, module by module.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
Every permission a staff role can have, and what it allows. Step by step: [Set up staff roles](handbook:staff/set-up-staff-roles).

## How permissions work

- A staff member can do something only if **both** your account and their role allow it. If the platform administrator removes a permission from your account, your staff lose it too, but their roles keep it saved.
- **tab** shows the module in the top menu and opens its list page. Most other permissions need **tab** to be useful, because without it the staff member can't reach the page.
- Buttons a role can't use are hidden. If a staff member opens a page anyway, they see "You have no permission."
- Indented permissions (shown with ↳) are steps inside a larger action, such as approving a refund inside checkout. Tick the larger action too, or the staff member can't reach them.
- After signing in, a staff member lands on the first page their role allows: Dashboard, Owners, Tenants, Properties, Leases, Invoices, Utilities, Staff, Service Requests, Agreement Templates or Settings, in that order.
- Staff only ever see records of your own account.

## Profile menu

| Permission | Allows |
|---|---|
| view package | **View Current Package** in the profile menu |
| boost limit | **+ Boost Lease Capacity**: buy more lease capacity |
| setting | Open **Settings** from the profile menu. Each Settings tab also needs its own permission below |

## Dashboard

| Permission | Allows |
|---|---|
| tab | The Dashboard page |
| lease list | Leases ending soon and leases pending action |
| pending refund list | Refunds waiting to be finished |
| ongoing maintenance list | Work orders still open |
| invoice list | Overdue and unpaid invoices |
| property analysis, unit analysis, room analysis | The occupancy cards: total, vacant, occupied, under maintenance and cleaning |

## Owner

| Permission | Allows |
|---|---|
| tab | The Owners list |
| create | **Add New Owner** |
| edit | Change owner details |
| bulk edit | The bulk edit grid. Also needs create or edit |
| delete | Deactivate an owner (their login stops) and restore them |
| show | Open **Owner Details** |

## Tenant

| Permission | Allows |
|---|---|
| tab | The Tenants list |
| create | **Add New Tenant** |
| edit | Change tenant details |
| bulk edit | The bulk edit grid. Also needs create or edit |
| delete | Make a tenant inactive (only when no lease is still open) |
| show | Open **Tenant Details** |
| view IC | See the IC / passport photos and documents |
| modify bank details | Add or change the tenant's bank account. Without it, bank fields are read-only |

## Property, Unit and Room

| Permission | Allows |
|---|---|
| property.tab | The Properties list |
| property.create / edit / delete | Add, change, remove and restore properties |
| property.bulk edit | The property bulk edit grid |
| property.show unit | Open a property page with its units |
| property.view room assets | The asset library |
| unit.create / edit / delete | Add, change, remove units |
| unit.show room | Open a unit page with its rooms |
| room.create / edit / delete | Add, change, remove rooms |
| room.show | Open a room page |

## Leases

| Permission | Allows |
|---|---|
| tab | The Leases list |
| show | Open a lease page |
| lease controller | **Create Lease** |
| agreement template | The **Agreement Templates** (document templates) list |
| upload stamping | Upload the LHDN stamping certificate and view it |
| view agreement | **View Agreement** and **View Refund Statement** |
| renew lease | **Renew Lease** |
| check out lease | **Check Out** and open the refund settlement |
| ↳ add fee type | Add a new fee type from the checkout window |
| ↳ add deduction item | Add or remove custom deductions |
| ↳ save draft | **Save as Draft** |
| ↳ set as pending | **Confirm & Set as Pending** |
| ↳ reject refund | **Return to Draft** a pending refund |
| ↳ approve refund | **Approve Refund** |
| ↳ revoke refund approval | **Revoke Approval** |
| ↳ proceed refund | **Proceed to Refund**: record the payout |
| ↳ create refund adjustment | Add or void a post-refund adjustment invoice after the refund is completed |
| cancel lease | **Cancel Lease** |
| auto generate invoice | **Auto Generate Invoice** on a lease |
| add manual invoice | **Add Manual Invoice**, and recreate a missing charge invoice |

Give **save draft** and **set as pending** to the people who prepare refunds, and **approve refund** to someone else, so every refund is checked by two people.

## Invoice

| Permission | Allows |
|---|---|
| tab | **Billing → Invoices** and the account statement |
| view invoice | Open invoice documents |
| view receipt | Open receipts |
| view payment proof | See payment slips tenants uploaded |
| void | **Void** an invoice |
| record payment | **Record Payment** |
| ↳ edit penalty / remove penalty | Change or remove the late penalty while recording a payment |
| ↳ edit processing fee / remove processing fee | Change or remove the processing fee while recording a payment |

## Fee types

| Permission | Allows |
|---|---|
| view | The **Fee Types** tab in Settings |
| create / edit / delete | Add, change, delete unused fee types |
| change status | Switch fee types Active or Inactive |
| rent, deposit, utility, service, penalty, management, invoice, item | Which categories the staff member can see and use. For example, **item** is needed to pick items in maintenance and checkout deductions |

## Utilities

| Permission | Allows |
|---|---|
| tab | **Billing → Utilities** |
| enter readings | **Enter Readings** and save them |
| manage meters | Configure, delete and record events for water meters |
| reading history | **Reading History** and **Charge details** |
| generate invoices | **Preview Invoices** and generate water invoices |
| manage charges | Split shared meters and make adjustments |
| correct invoices | Correct an issued water invoice (voids and replaces it) |
| tariff tab | See water tariffs |
| edit tariffs | Create, change, enable, disable and assign tariffs |

## Document template

| Permission | Allows |
|---|---|
| create | **Create New Template** |
| preview | Preview a template |
| print | Print a template |
| edit | Save a new version of a template |
| set active document | Choose which version is active |

## Service request

| Permission | Allows |
|---|---|
| tab | **Operations → Service Requests**: read tenant conversations |
| reply | Send messages and attachments |

## Maintenance

| Permission | Allows |
|---|---|
| tab | **Operations → Maintenance** in the menu |
| view | See work orders and their details. Needed with tab to open the page |
| create | **Add New Maintenance**, and **Create Maintenance** from a conversation |
| edit | **Edit Maintenance** |
| assign | **Assign Contractor** / **Change Contractor** |
| complete | **Complete** a work order |

## Staff

| Permission | Allows |
|---|---|
| tab | **People → Staff** |
| create | **Add New Staff**, also from the assign-contractor window |
| edit | Change staff details, role and Active / Inactive |
| delete | Delete a staff member and their login |
| show | Open **Staff Details** |

## Settings

| Permission | Allows |
|---|---|
| payment tab | The **Payment** tab |
| late payment setting / edit late payment | See / change **Late Payment Penalty** and **Processing Fee** |
| payment collection setting / edit payment collection | See / change the wallet policy (**Auto-pay Invoices from User Wallet**) and **Owner Auto Invoices** |
| lease tab | The **Lease** tab |
| recurring invoice setting / edit recurring invoice | See / change **Recurring Invoice Settings** |
| pending renewal setting / edit pending renewal | See / change **Pending Renewal Settings** |
| place names setting / edit place names | See / change **Property, Unit and Room Names** on the System tab (road number after names) |
| utility tab / edit utility meter prices | See / change water tariffs in **Settings → Utility** |
| manage passkeys | Add and remove the staff member's own passkeys for device sign-in |
| user role tab | The **Staff Role Permissions** tab |
| create new role / edit user role / delete user role | Create, change and delete staff roles |
| system tab | Platform administrator only; can't be given to staff |

Be careful with **user role tab** and **edit user role**: a staff member with them can change what every role, including their own, is allowed to do.
MD,
    ],
];
