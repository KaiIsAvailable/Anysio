<?php

// Utilities module: utility services, water readings, invoices, charge details, meter setup and tariffs.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'enter-water-meter-readings', 'title' => 'Enter water meter readings', 'area' => 'Billing', 'sort_order' => 220,
        'summary' => 'Record this month\'s water meter readings for every property, unit and room.',
        'sections' => [
            ['heading' => 'open-water-reading-entry', 'routes' => ['admin.utilities.index']],
            ['heading' => 'enter-the-readings', 'routes' => ['admin.utilities.readings']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Each month, enter the current reading of every water meter. Anysio uses the readings to work out usage and the water charge.

## Before you start

- Only places with a water meter appear. Meters are added in the **Water Meter** section of the property, unit or room form.
- The opening reading is part of the meter setup. See [Set up a water meter](handbook:staff/set-up-a-water-meter).

## Open Water Reading Entry

1. In the top menu, open **Billing → Utilities**.
2. Click **Enter Readings**.

![The Utilities page with the Enter Readings button](utilities.png)

## Enter the readings

1. Choose the **Billing month**. This is the invoice cycle the readings belong to.
2. Set the **Reading date**: the day the meters were actually read. It can fall in another month, but not in the future.
3. Optionally choose a **Property** to see only its meters, in meter order.
4. Type each meter's current reading in **Enter reading**. The two previous readings and their dates are shown for comparison. The usage and amount appear as you type.
5. For a meter billed from the provider's bill, also enter the **Provider bill amount (RM)** and **Provider bill reference**.
6. Click **Save Readings**.

You can save some readings now and finish the rest another day. Blank meters stay open. The progress bars show how many meters have a reading, for all meters and for the chosen property.

![Water Reading Entry with the billing month, reading date and meter list](reading-entry.png)

## Missing previous dates

If some meters have no date for their previous reading, open **Missing previous reading dates** and enter the **Previous date (where not set)**. Dates already recorded are not changed.

## If you leave the page before saving

Your typing is kept in this browser tab as a draft, even after a refresh. The bar shows the number of **pending readings** and **Draft kept in this tab**. Nothing is saved for others until you click **Save Readings**. **Discard draft** goes back to the saved values.

## When a reading looks wrong

A reading lower than the previous one can still be saved. Anysio leaves its usage and amount empty until the reading is corrected, or a meter replacement, reset or rollover is recorded. These readings are skipped when invoices are made.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'generate-water-invoices', 'title' => 'Generate water invoices', 'area' => 'Billing', 'sort_order' => 230,
        'summary' => 'Turn saved water readings into invoices for tenants, or owners when a place has no lease.',
        'sections' => [], 'routes' => [],
        'body' => <<<'MD'
After the readings for a billing month are saved, create the water invoices.

## Who is billed

- A place with a lease: the tenant of that lease.
- A place with no lease of its own: the owner of the place. Room leases inside a unit don't count for the unit's own meter.
- One invoice is made per payer per place. Charges for the same lease are combined.

## Preview the invoices

1. Open **Billing → Utilities → Enter Readings** and choose the **Billing month**.
2. Save any readings you typed. The preview uses saved readings only.
3. Click **Manage meters**, then **Preview Invoices**.

The preview shows the number of **Invoices to generate**, **Meters included**, the **Total amount**, the invoice date and the payment due date. For each reading it lists:

- **Billed To**: the tenant or owner, labelled **Tenant** or **Owner**.
- **Property / Unit / Room** and the **Reading period**.
- **Amount**: hover over the icon for the tariff and calculation. A shared meter shows the share calculation.
- **Status**: **Ready**, **Generated** with the invoice number, or **Can't generate** with the reason.

![Preview Water Invoices with the invoices to generate and the readings left out](invoice-preview.png)

## Generate the invoices

1. When the preview is correct, click the generate button.
2. The new invoices appear under **Billing → Invoices**.

Readings that already have an invoice show **Invoice generated** with the invoice number.

## Shared meters

When one meter is shared, open **Charge details** on the reading and approve how the charge is split before you generate. See [Check and adjust a water charge](handbook:staff/check-a-water-charge).
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'check-a-water-charge', 'title' => 'Check and adjust a water charge', 'area' => 'Billing', 'sort_order' => 232,
        'summary' => 'See how a water charge was calculated, split a shared meter, adjust or correct it.',
        'sections' => [
            ['heading' => 'open-the-charge', 'routes' => ['admin.utilities.charges.show']],
            ['heading' => 'reading-history', 'routes' => ['admin.utilities.history']],
        ],
        'routes' => [],
        'body' => <<<'MD'
## Open the charge

On **Water Reading Entry**, the Utilities list or **Reading History**, click **Charge details** on a reading. **Water Charge Details** shows the place, meter, reading dates, previous and current reading, consumption, and how the amount was calculated with the tariff.

## Split a shared meter

A shared source meter must be split before it can be invoiced. Under **Allocate Shared Charge**:

1. Choose the **Allocation method**:
   - **Equal shares**: one share each.
   - **Occupant count × days**.
   - **Configured percentage**: must total 100%.
   - **Submeter consumption**: from each connected submeter reading.
   - **Authorized manual amounts**: must total the charge exactly.
2. Click **Use eligible leases** to fill in the leases for the period, or **Add lease** and **Add vacancy share** one by one. Set the **From** and **To** dates of each.
3. Enter the **Allocation reason / contractual basis**.
4. Tick that you reviewed all occupied and vacant spaces and tenant changes.
5. Click **Save Allocation**.

Before it is invoiced, an allocation can be removed with **Revoke Unbilled Allocation** and a reason.

## Adjust a charge

Under **Authorized Adjustment**, enter a **Signed amount (RM)**, minus for a discount, and a **Reason**. Click **Save Adjustment**.

## Correct an issued charge

When the invoice is already issued:

1. Under **Correct Issued Charge**, enter the **Corrected final amount (RM)** and the **Correction reason and calculation evidence**.
2. Click **Preview Correction**. The preview shows the old and new amount and the difference.
3. Tick **Void the current invoice and issue this replacement.** and click **Confirm Correction**.

The old invoice is voided and replaced. Any amount already paid goes to the payer's wallet. The original readings stay in the history.

## Reading history

On **Billing → Utilities**, click **Reading History** to see every saved reading with its place, owner, tenant, usage, amount and invoice.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'set-up-a-water-meter', 'title' => 'Set up a water meter', 'area' => 'Billing', 'sort_order' => 218,
        'summary' => 'Check the list of utility services, configure a meter and record a meter replacement or reset.',
        'sections' => [['heading' => 'configure-a-meter', 'routes' => ['admin.utilities.edit']]],
        'routes' => [],
        'body' => <<<'MD'
Water meters are added on the property, unit or room form. This chapter covers checking and changing them afterwards.

## See all services

**Billing → Utilities** lists every utility service by place, with the current tenant, account, meter, the latest readings, usage and amount. Search, or click **Filters** to narrow the list. A super admin first chooses the **Management account**.

## Configure a meter

1. Open **Enter Readings** and click **Manage meters**.
2. Click the pencil icon on a meter. **Configure Utility Service** opens.
3. Set the **Service label**, **Billing method** (**Metered**, **Fixed** or **Shared**) and **Status**.
4. Choose the **Charge scope**: **Individual lease** bills one lease. **Shared source meter** must be split before invoicing.
5. Optionally enter the **Physical meter number**, the **Parent / shared service**, and the **Opening reading** with its date.
6. Click **Save Service**.

Saving marks the service active, unless you choose **Inactive**. Make services that don't apply **Inactive**: their history is kept.

## Replacement, reset or rollover

Record the event before you enter the reading it affects, so earlier readings and invoices stay correct.

1. On **Configure Utility Service**, open **Meter replacement, reset, rollover or correction**.
2. Choose the type and enter the **Event date**.
3. Enter the **Old meter closing reading** and **New meter opening reading**, or the **Meter capacity** for a rollover.
4. Enter the **New physical meter serial** if it changed, and the **Reason / evidence**.
5. Click **Record Meter Event**.

## Delete meters

- On the Utilities list, click the bin icon and **Delete Service**.
- On **Enter Readings**, under **Manage meters**, tick meters and click **Delete Selected**.

Existing readings and invoices are kept.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'set-up-water-tariffs', 'title' => 'Set up water tariffs', 'area' => 'Billing', 'sort_order' => 215,
        'summary' => 'Create the water rates your account charges and choose which meters use them.',
        'sections' => [], 'routes' => ['admin.utilities.tariffs'],
        'body' => <<<'MD'
A tariff is the price list used to turn water readings into charges.

To open tariffs, click your name at the top right, then **Settings**, and open the **Utility** tab. You can also click the tariff link at the top of **Water Reading Entry**.

## Official provider tariffs

**Official Provider Tariffs** are reference schedules from the water provider. Only the platform Super Admin can publish them. They are for reference and are kept separate from what you charge.

## Create a custom tariff

**Custom Tariffs** are the charges your account bills to tenants.

1. Under **Custom Tariffs**, click **Create Custom Tariff**.
2. Enter the **Tariff Name**, **State**, **Customer Category** and **Rates Effective From**.
3. Choose the **Calculation Method**:
   - **Custom tiered / progressive blocks**: under **Meter Rate Blocks (RM / m3)**, click **Add Block** for each tier and enter its **Cumulative Upper Limit (m3)** and **Rate per m3 (RM)**. Leave the last block with no upper limit.
   - **Custom flat rate per m3**: one rate for all usage.
   - **Fixed monthly water charge**: the same amount every month.
   - **Actual provider bill for allocation**: share the real provider bill.
4. Choose the **Minimum Charge Policy** and, if needed, the **Minimum Monthly Charge (RM)**.
5. Tick **I confirm these landlord charges follow the tenancy billing policy.** Tick **Use this tariff as the account default for new charges.** if it should be the default.
6. Enter a **Reason / Change Note** and click **Save Tariff Version**.

![The custom tariff form](custom-tariffs.png)

## Change a tariff

Click **Edit / New Version** on the tariff. Saving creates a new version; charges already saved and invoices already issued are not recalculated. **Modification history** lists the earlier versions. Use **Disable** or **Enable** to control whether a tariff can be used.

## Assign a tariff to meters

1. Under **Assign Tariff to Properties / Meters**, choose the **Tariff**.
2. Choose **Properties (all current water meters)** or **Individual Meters**.
3. Enter the **Effective From** date and a **Reason**.
4. Click **Save Assignments**.

Existing invoices are not recalculated.

## Try a tariff

Use **Price Calculation Preview** to choose a tariff and enter readings to see the charge. It is a preview only; nothing is saved.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-utilities', 'title' => 'Utilities overview', 'area' => 'Billing', 'sort_order' => 210,
        'summary' => 'How water meters, readings, tariffs and utility invoices fit together, and who pays.',
        'sections' => [], 'routes' => ['admin.utilities.*'],
        'body' => <<<'MD'
Utilities turns monthly water meter readings into invoices. Recording staff enter readings; reviewers check charges and generate invoices.

## How it fits together

1. **Meter**: a water meter belongs to a property, unit or room. See [Set up a water meter](handbook:staff/set-up-a-water-meter).
2. **Readings**: staff enter the current reading each billing month. See [Enter water meter readings](handbook:staff/enter-water-meter-readings).
3. **Charges**: Anysio works out usage and the charge from the tariff assigned to the meter. See [Set up water tariffs](handbook:staff/set-up-water-tariffs).
4. **Invoices**: reviewed charges become invoices. See [Generate water invoices](handbook:staff/generate-water-invoices).

## Who pays

The payer is decided when invoices are generated, not when the meter is set up.

| Situation | Billed to |
|---|---|
| The metered place has a lease | The tenant |
| The metered place has no lease of its own | The owner of the place |
| The owner is your own management account | Not billed |
| A tenant changed during the period | Split it by hand on the charge |

## Tariffs

Accounts without their own tariff use the published default domestic schedule. Editing rates creates a new version. Saved charges and issued invoices keep the rates they were calculated with.

## Shared meters

A shared source meter is split between tenants and vacant spaces by equal shares, occupant days, percentages, submeter usage or manual amounts. The split needs a reason and must be saved before invoicing. See [Check and adjust a water charge](handbook:staff/check-a-water-charge).

## Corrections

An issued water invoice is corrected from its charge: the invoice is voided and replaced, and any payment goes to the payer's wallet. Wrong physical readings are fixed with a meter event, so history stays intact.

## Permissions

Utilities has its own permissions: tab, enter readings, manage meters, reading history, generate invoices, manage charges, correct invoices, tariff tab and edit tariffs.

## Pages

| Page | What it is for |
|---|---|
| Utilities | All utility services by place |
| Water Reading Entry | Enter readings, manage meters, preview and generate invoices |
| Configure Utility Service | One meter's setup and meter events |
| Water Charge Details | One reading's calculation, split, adjustment and correction |
| Utility Reading History | All saved readings |
| Settings → Utility | Tariffs and tariff assignment |
MD,
    ],
];
