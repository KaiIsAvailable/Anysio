---
book: staff
slug: show-road-numbers
title: Show road (Jalan) numbers with unit numbers
area: Administration
sort_order: 705
status: published
summary: Show the road number from the address after property names, unit numbers or room numbers, for example 23-1-1(10), and search by it.
sections:
  - turn-it-on: admin.settings.index
---

Some places use the same unit numbers on different roads. Turn on the road number so every page shows which road a place is on. For example, unit 23-1-1 at JALAN KAMPAR BARAT 10 shows as **23-1-1(10)**.

It is off at first, so names show as normal (23-1-1). It applies to your whole account.

## Turn it on

1. Click your name at the top right, then **Settings**.
2. Open the **System** tab.
3. In **Property, Unit and Room Names**, click the edit button.
4. Turn on **Show road (Jalan) number**.
5. In **Apply to**, choose **Property**, **Unit** and/or **Room**. For example, choose only **Unit** to add the number wherever a unit number is shown.
6. Click **Save Names**.

## Where the number comes from

- Anysio reads the unit's **Address**. If the unit has no address, it uses the property's **Address**. A room uses its unit's address, then the property's.
- It takes the first number after **Jalan**, **Jln**, **Lorong**, **Lrg**, **Persiaran** or **Lebuh**:
  - JALAN KAMPAR BARAT 10, TAMAN KAMPAR BARAT, 31900 KAMPAR shows **(10)**
  - Jalan SS 2/24 shows **(2/24)**
  - Lorong 3A shows **(3A)**
- If the address has no road number (for example Jalan Mawar), the plain name shows.
- Postcodes are never used.

To change the number a place shows, update its address on the unit or property page. It updates straight away.

## Where you see it

Everywhere the chosen names appear: the dashboard, property, unit and room pages, owner pages, leases, invoices and printed invoices, agreements, utilities, maintenance, service requests, the owner portal and the tenant's lease pages. Edit forms and bulk edit keep the plain number, because that is what you type.

## Search by road number

With it turned on, every search box that finds properties, units or rooms also finds them by road:

- **23-1-1(10)** finds unit 23-1-1 on road 10
- **(10)** or **10** finds every place on road 10
- **Jalan 10** works too

On **Leases**, click **Filters** and enter a road number in **Jalan** to see only leases on that road.
