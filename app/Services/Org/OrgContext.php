<?php

namespace App\Services\Org;

use App\Models\Org;
use App\Models\OrgAccount;
use App\Models\OrgSubscription;

class OrgContext
{
    public ?string $serviceKey = null;

    public ?int $quotaRowId = null;

    public ?int $quotaBefore = null;

    public ?int $quotaAfter = null;

    public bool $quotaReserved = false;

    public bool $idempotentReplay = false;

    public function __construct(
        public readonly Org $org,
        public readonly OrgAccount $account,
        public readonly OrgSubscription $subscription,
    ) {}

    public function packageId(): ?int
    {
        return $this->subscription->package_id;
    }
}
