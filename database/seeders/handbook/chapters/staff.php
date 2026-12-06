<?php

// Staff module: staff list, add, details, edit and roles.

return [
    [
        'status' => 'published',
        'book' => 'staff', 'slug' => 'manage-staff', 'title' => 'Add and manage staff', 'area' => 'Staff', 'sort_order' => 520,
        'summary' => 'Add team members, give them a role, and change or remove them later.',
        'sections' => [
            ['heading' => 'add-a-staff-member', 'routes' => ['admin.staff.create']],
            ['heading' => 'find-a-staff-member', 'routes' => ['admin.staff.index']],
            ['heading' => 'open-a-staff-member', 'routes' => ['admin.staff.show']],
            ['heading' => 'edit-a-staff-member', 'routes' => ['admin.staff.edit']],
        ],
        'routes' => [],
        'body' => <<<'MD'
Staff are the team members who work in your account. What each one can do is set by their role.

## Add a staff member

1. In the top menu, open **People → Staff**.
2. Click **Add New Staff**. A window opens.
3. Enter the **Full Name** and **Email Address**. Tick **Mark email as verified immediately** if you've already checked the email is theirs.
4. Enter the **Phone Number**, then a **Password** and **Confirm Password**.
5. Choose the **Staff Position / Role**. If the role you need doesn't exist, click **Add New Role**. See [Roles](#roles).
6. Click **Create Staff**.

After saving, the new login email and password are shown once at the top of the staff list. Pass them to the staff member.

![The Staff list](staff-list.png)

## Find a staff member

The **Staff** list shows each person's role, who manages them and when they joined. **Verified** or **Unverified** shows whether they've confirmed their email. Search by name.

## Open a staff member

Click a row. **Staff Details** shows their phone, **Position / Title**, **Date Joined**, **Direct Manager**, **Management ID** and **Status**.

## Edit a staff member

1. On **Staff Details**, click **Edit Staff**. You can also click the pencil icon on the list.
2. Change the **Full Name**, **Phone Number**, **Email Address** or **Staff Position / Role**. Tick **Mark email address as verified** if needed.
3. Set **Account Status** to **Active** or **Inactive**.
4. Click **Save Changes**.

Inactive staff can't sign in, and anyone already signed in is signed out on their next click. They also aren't offered when you assign maintenance work. Set them back to **Active** to let them in again.

## Remove a staff member

Click **Delete** on **Staff Details**, or the bin icon on the list, and confirm. This removes their login, and it can't be undone from the screen.

To keep their history and let them come back later, set them to **Inactive** instead.

## Roles

A role is a named set of permissions, such as "Accounts" or "Site staff".

1. Click **Add New Role** on the staff form, or **Create New Role** in **Settings → Staff Role Permissions**.
2. Enter the **Role Name**.
3. Under **Assign Initial Permissions**, tick what the role may do. **Select All** ticks a whole module.
4. Click **Save Role**.

To change a role later, open **Settings → Staff Role Permissions**, choose the **Staff Role**, click **Edit Permissions**, change the ticks and click **Save Permissions**. **Delete Role** removes a role.
MD,
    ],
    [
        'status' => 'published',
        'book' => 'management', 'slug' => 'overview-staff', 'title' => 'Staff overview', 'area' => 'Staff', 'sort_order' => 520,
        'summary' => 'How staff, roles and permissions decide who can see and do what.',
        'sections' => [], 'routes' => ['admin.staff.*'],
        'body' => <<<'MD'
Staff are the people who work in your account. Each staff member belongs to one management account and has one role.

Step by step: [Add and manage staff](handbook:staff/manage-staff).

## Roles and permissions

- A **role** is a named set of permissions. You create roles for your own account.
- Permissions are grouped by module, such as Property, Tenant, Leases, Invoice and Utilities. Each module has its own actions, for example create, edit, delete or record payment.
- A staff member can only do what **both** your account's package and their role allow.
- Changing a role's permissions changes it for everyone with that role straight away.

Roles are managed in **Settings → Staff Role Permissions**. See [Settings overview](handbook:management/overview-settings).

## What staff can see

Staff only see the records of their own management account: its properties, owners, tenants, leases and invoices. Pages and buttons they have no permission for are hidden. If they open one anyway, they see "You have no permission."

## Active, inactive and deleted

| State | Can sign in | Offered for maintenance work |
|---|---|---|
| Active | Yes | Yes |
| Inactive | No | No |
| Deleted | No | No |

**Inactive** blocks sign-in at once and keeps the staff member's record, so they can be made active again. Use it when someone leaves or is on long leave. Deleting removes the login and can't be undone from the screen.

## Permissions

The **Staff** module has: tab, create, edit, delete and show. Creating, editing and deleting roles are **Settings** permissions: create new role, edit user role and delete user role.
MD,
    ],
];
