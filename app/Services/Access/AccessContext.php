<?php

namespace App\Services\Access;

class AccessContext
{
    public function __construct(
        public ?string $email = null,
        public ?string $ip = null,
        public ?string $countryCode = null,
        public ?string $countrySource = null,
        public ?object $override = null,
        /** @var array<int,string> */
        public array $roles = [],
        public ?string $roleProfile = null,
        public ?string $serviceKey = null,
        public ?string $serviceName = null,
        public ?string $routeName = null,
        public string $subscriptionAccessType = 'none', // direct|inherited|none|bypass
        public ?string $grantedViaServiceKey = null,
        public ?string $deniedBy = null,
        public ?string $denyCode = null,
        public ?string $denyMessage = null,
        /** @var array<int,string> */
        public array $bypassedRules = [],
    ) {}

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles, true);
    }

    public function overrideEnabled(string $rule): bool
    {
        if (! $this->override || ! $this->override->is_active) {
            return false;
        }
        $rules = is_array($this->override->rules) ? $this->override->rules : (json_decode((string) $this->override->rules, true) ?: []);

        return (bool) ($rules[$rule] ?? false);
    }

    public function markBypass(string $rule): void
    {
        if (! in_array($rule, $this->bypassedRules, true)) {
            $this->bypassedRules[] = $rule;
        }
    }

    public function deny(string $by, string $code, string $message): void
    {
        $this->deniedBy = $by;
        $this->denyCode = $code;
        $this->denyMessage = $message;
    }
}
