<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiRequestLog extends Model
{
    protected $table = 'api_request_logs';

    public $timestamps = false;

    protected $fillable = ['request_id', 'realm', 'service_name', 'service_key', 'route_name', 'method', 'path', 'ip', 'country_code', 'account', 'org_id', 'org_account_email', 'org_subscription_id', 'roles', 'role_profile', 'payload', 'response', 'status_code', 'denied_by', 'deny_code', 'bypassed_rules', 'override_id', 'subscription_access_type', 'granted_via_service_key', 'duration_ms', 'request_bytes', 'response_bytes', 'user_agent', 'error', 'created_at'];

    protected $casts = ['roles' => 'array', 'payload' => 'array', 'bypassed_rules' => 'array', 'status_code' => 'integer', 'duration_ms' => 'integer', 'request_bytes' => 'integer', 'response_bytes' => 'integer', 'org_subscription_id' => 'integer'];
}
