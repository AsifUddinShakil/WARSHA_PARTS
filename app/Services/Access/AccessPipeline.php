<?php

namespace App\Services\Access;

class AccessPipeline
{
    public function __construct(private readonly AccessContextResolver $resolver) {}

    public function evaluate(AccessContext $ctx): AccessContext
    {
        // 1) account active (optional; currently driven only by override presence of rule in future)
        // no account table status wired yet; keep hook.

        // 2) country (global)
        if ($ctx->overrideEnabled('country')) {
            $ctx->markBypass('country');
        } else {
            $countryAllowed = $this->resolver->isCountryAllowed($ctx->countryCode);
            if ($countryAllowed) {
                // ok
            } elseif ($ctx->countryCode === null) {
                $failMode = strtolower((string) config('access.country_unresolved', 'deny'));
                if ($failMode === 'allow') {
                    // allow unknown country
                } else {
                    $ctx->deny('country', 'COUNTRY_UNRESOLVED', 'Country could not be resolved for this request.');

                    return $ctx;
                }
            } else {
                $ctx->deny('country', 'COUNTRY_BLOCKED', 'Requests from your country are not allowed.');

                return $ctx;
            }
        }

        // 3) subscription / entitlement
        if (! $ctx->email) {
            $ctx->deny('auth', 'INVALID_USER_EMAIL', 'A valid user email is required.');

            return $ctx;
        }

        if ($ctx->overrideEnabled('subscription')) {
            $ctx->markBypass('subscription');
            $ctx->subscriptionAccessType = 'bypass';
        } else {
            $access = $this->resolver->subscriptionAccess($ctx->email, (string) $ctx->serviceKey);
            $ctx->subscriptionAccessType = $access['type'] ?? 'none';
            $ctx->grantedViaServiceKey = $access['granted_via'] ?? null;
            if (! ($access['allowed'] ?? false)) {
                if ($access['expired'] ?? false) {
                    $ctx->deny('subscription', 'SUBSCRIPTION_EXPIRED', 'Your subscription for this service has expired.');
                } else {
                    $ctx->deny('subscription', 'SERVICE_NOT_SUBSCRIBED', 'You are not subscribed to this service.');
                }

                return $ctx;
            }
        }

        // 4) role/authorization - never bypassed. For now enforce only if service has role restrictions configured.
        // Optional future: api_service_roles table. Currently allow if authenticated+subscribed; roles captured for response/log.

        return $ctx;
    }
}
