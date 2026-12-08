---
book: staff
slug: modify-lease-charges
title: Modify lease charges
area: Leases
sort_order: 306
status: published
summary: Add a missed deposit, change the rent from a date, stop or remove a charge on the current term, with a reason.
---

Use **Modify Lease Charges** to correct or change the charges of the current term, for example a deposit that was collected before you started using Anysio. Invoices already issued are never changed. To correct one, void it (see [Void an invoice](handbook:staff/void-an-invoice)).

You need the **Modify Lease Charges** permission. The **MODIFY LEASE CHARGES** button shows at the top of **Lease Progression** on the lease page when the current term is selected.

## Open the window

1. Open **Leases** and click the lease.
2. At the top of **Lease Progression**, click **MODIFY LEASE CHARGES**.
3. **Current Charges** lists every charge of the current term.

Nothing can be changed when the lease is cancelled, or when its check-out refund is past **Draft**.

## Add a deposit collected before Anysio

1. Click **+ Add Deposit**.
2. Choose the deposit **Fee Type**, such as Security Deposit, and enter the **Amount (RM)**.
3. Choose **Already received (brought forward)**.
4. Enter the **Date Received** and, if you have it, the **Old Receipt / Reference No**.
5. Type the **Reason for Change**, then click **Save Changes**.

The deposit is recorded as paid with the payment method **Brought forward**. The tenant is not billed or notified, no wallet money moves, and the deposit is refunded at check-out.

If the deposit should be paid now, choose **Bill tenant now** instead: an invoice is created today.

## Change the rent from a date

1. Under **Current Charges**, enter the new **Amount (RM)** of the recurring charge.
2. If the charge already has invoices, enter **Effective From**. Billing periods starting on or after this date use the new amount, earlier periods keep the old amount.
3. Type the **Reason for Change** and click **Save Changes**.

The old charge ends the day before and a new charge starts on that date. The date cannot be a period that is already invoiced: void that invoice first, or choose a later date.

## Add a recurring or one-time charge

- **+ Add Recurring Charge**: choose the fee type, amount, **Frequency** and **Start Billing From**. Recurring invoices bill it from that date.
- **+ Add One-time Charge**: choose the fee type and amount. An invoice is created today.

## Stop or remove a charge

- **Stop this charge**: for a recurring charge, enter the date of the last billing period. Later periods are not billed.
- **Remove (never invoiced)**: only for a charge that is not on any invoice. A charge already on an invoice stays: void the invoice instead.

## Change history

Every save keeps who made it, when, the reason, and each change with its old and new value. Open **Change History** at the bottom of the window to see the last changes.
