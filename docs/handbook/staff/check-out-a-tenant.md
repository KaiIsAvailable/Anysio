---
book: staff
slug: check-out-a-tenant
title: Check out a tenant
area: Leases
sort_order: 320
status: published
summary: End a lease and settle the deposit refund.
---

Checking out ends the lease and settles the deposit refund. The refund moves through **Draft**, **Pending**, **Approved** and **Refunded**. Each step may need a different role.

## Start the checkout

1. Open **Leases** and click the lease.
2. Under **Lease Progression**, click **CHECK OUT**. If a refund was already started, the button reads **CONTINUE REFUND** or **VIEW REFUND**.
3. Enter the **Check Out Date**.
4. Choose the **Refund Agreement Template**. Click **Preview Refund Template** to check it.

![The Check Out Lease window with the refund workflow and settlement items](checkout-form.png)

## Check the settlement

The **Refund Settlement Items** show:

- **Total Deposit Collected**;
- the **Wallet Balance to Refund**, if the tenant has wallet credit;
- **Auto-Detected Unpaid Invoices**, which are deducted;
- **Custom Deductions & Charges** you add with **+ Add Deduction Item**, for charges that are not repair work, such as a lost key or a notice fee. Choose the item and quantity. Click **+ Add Fee Type** if the item doesn't exist yet.

The **Nett Refund Amount** is the deposit and wallet balance less all deductions.

## Damage found at check-out

Raise a repair or cleaning job in **Maintenance** instead of adding it as a deduction:

1. Create the work order for the room, unit or property. See [Create a work order](handbook:staff/create-a-work-order).
2. When the job is done, click **Complete**, choose **Tenant** under **Who Pays** and check the **Charge Amount (RM)**.
3. A **Maintenance** invoice is created on the lease. While the refund is still a draft, it shows under **Auto-Detected Unpaid Invoices** and is taken from the deposit.

Keep the refund as a draft until these jobs are completed. A job completed after the refund is paid becomes a post-refund adjustment, and the tenant must pay it directly.

Deductions can only be changed while the refund is a draft. Final charges after checkout are added with **Add Manual Invoice** while the refund is a draft. See [Invoices on a lease](handbook:staff/bill-a-lease).

## Move the refund forward

1. **Save as Draft** while you are still working on it.
2. **Confirm & Set as Pending** when it is ready for approval.
3. The approver clicks **Approve Refund**, or **Return to Draft** with a reason.
4. After approval, invoices on this lease can't be added or voided. **Revoke Approval** (with a reason) reopens it.
5. Pay the tenant from your bank. Then choose the **Refund Bank Account**, enter the **Payment Reference** and click **Proceed to Refund**.

When the refund is complete the window shows **Refund Completed**. Check-out does not create work orders. Raise repairs in **Maintenance** as described above.

Recording the refund in Anysio does not transfer the money. Make the bank transfer yourself.

## Refund statement

Click **VIEW REFUND STATEMENT** on the lease to see or print the settlement for the tenant.
