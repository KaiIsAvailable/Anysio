---
book: staff
slug: enter-water-meter-readings
title: Enter water meter readings
area: Billing
sort_order: 220
status: published
summary: Record this month's water meter readings for every property, unit and room.
sections:
  - open-water-reading-entry: admin.utilities.index
  - enter-the-readings: admin.utilities.readings
---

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
