<?php

namespace App\Observers;

use App\Models\Lease;
use App\Services\NotificationService;

class LeaseObserver
{
    public function __construct(protected NotificationService $notifications) {}

    public function created(Lease $lease): void
    {
        $this->notifications->leaseCreated($lease);
    }

    public function updated(Lease $lease): void
    {
        if (($lease->wasChanged('is_pending_renewal') && $lease->is_pending_renewal)
            || ($lease->wasChanged('status') && strtolower($lease->status) === 'pending_renewal')) {
            $this->notifications->leasePendingRenewal($lease);
        }
    }
}
