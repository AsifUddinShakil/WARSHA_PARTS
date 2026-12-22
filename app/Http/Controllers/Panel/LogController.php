<?php

namespace App\Http\Controllers\Panel;

use App\Services\Admin\RequestLogQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends PanelController
{
    public function __construct(private readonly RequestLogQuery $logs) {}

    public function index(Request $request): View
    {
        return view('admin.logs.index', [
            'logs' => $this->logs->paginate($request->only([
                'request_id', 'account', 'service_key', 'status_code', 'denied_by', 'country_code', 'from', 'to',
            ])),
            'filters' => $request->only([
                'request_id', 'account', 'service_key', 'status_code', 'denied_by', 'country_code', 'from', 'to',
            ]),
            'summary' => $this->logs->summary(),
        ]);
    }

    public function show(int $id): View
    {
        return view('admin.logs.show', [
            'log' => $this->logs->find($id),
        ]);
    }
}
