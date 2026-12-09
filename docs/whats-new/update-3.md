# Update 3: Road (Jalan) numbers

Changes made after Update 2. Not on the server yet.

**Title:** Road (Jalan) numbers
**Summary:** Show the road number after property, unit and room names on every page, and search by it.

**Show to**: "System Admin" is the platform super admin; "Management User" means agent and owner admins and their staff.

---

### 1. Show the road (Jalan) number after unit numbers
- **Type:** New
- **Page or module:** Settings → System → Property, Unit and Room Names
- **Show to:** Management User, Tenant, Owner
- **Details:** You can now show the road number from the address after the name, for example **23-1-1(10)** for a unit at JALAN KAMPAR BARAT 10. Turn on **Show road (Jalan) number** in **Settings → System → Property, Unit and Room Names**, then choose **Property**, **Unit** and/or **Room** in **Apply to**. It then shows on every page: the dashboard, property, unit and room pages, leases, invoices, utilities, maintenance, service requests, and the owner and tenant pages. It is off at first. If an address has no road number, the plain name shows.
- **Pictures:** none

### 2. Search by road number
- **Type:** New
- **Page or module:** Search on every page, Leases → Filters
- **Show to:** Management User
- **Details:** When road numbers are turned on, search boxes also find places by road: type **23-1-1(10)** for unit 23-1-1 on road 10, or **(10)** or **10** for everything on road 10. On **Leases**, the **Filters** panel has a new **Jalan** field to show only leases on one road.
- **Pictures:** none

### 3. Modify Lease
- **Type:** New
- **Page or module:** Leases → lease page → beside Back to Lease List
- **Show to:** Management User
- **Details:** A new **Modify Lease** button lets you correct the current term, with a **Reason for Change** that is kept in the change history. Fix the **Start Date** and **End Date** while the term has no invoice and is not stamped, or choose another **Agreement** before stamping. Add a deposit that was missed, for example one collected before you started using Anysio: an invoice is created today, and if the tenant already paid, use **Record Payment** with the date it was really paid so it is refunded at check-out. You can also change the rent or **Frequency** from an **Effective From** date (invoices already issued keep the old amount), add a one-time or recurring charge, stop a recurring charge, or remove a charge that was never invoiced. Owners give staff access with the new **Modify Lease** permission.
- **Pictures:** none

### 4. Close reminders for the rest of your login
- **Type:** Improved
- **Page or module:** Reminders at the bottom of every page (Install ANYSIO PMS APP, Enable notifications, Advance payment available)
- **Show to:** Management User, Tenant, Owner
- **Details:** Clicking the **X** on a reminder now closes it on every page until you log in again. You no longer need to tick **Do not show again during this login** first, so that tick box has been removed. To keep a reminder nearby instead, use the arrow to minimize it to a small bar.
- **Pictures:** none

### 5. Faster page loading
- **Type:** Improved
- **Page or module:** All pages
- **Show to:** Management User, Tenant, Owner
- **Details:** Moving from page to page is now faster, most of all for staff accounts. The menu checks what you are allowed to see once per page instead of again for every menu item, and pages no longer download tools they do not use.
- **Pictures:** none

### 6. View Stamping in a preview window
- **Type:** Improved
- **Page or module:** Leases list (Stamping column) and lease page, beside View Agreement
- **Show to:** Management User
- **Details:** After you upload the stamping certificate, a **VIEW STAMPING** button appears beside **VIEW AGREEMENT** on the lease page, and replaces **View Cert** on the Leases list. It opens the certificate in a preview window with the reference number and stamping date, the same way payment proofs open on invoices. Use **Open Full File** to open it in a new tab.
- **Pictures:** none

### 7. Cancel Lease fixes
- **Type:** Fixed
- **Page or module:** Leases list, tenant page and room page (ACTIONS → Cancel Lease)
- **Show to:** Management User
- **Details:** **Cancel Lease** now works from the leases table on tenant and room pages. An ended lease can no longer be cancelled from the Leases list, the same as on the lease page: use **Check Out** to close an ended lease.
- **Pictures:** none
