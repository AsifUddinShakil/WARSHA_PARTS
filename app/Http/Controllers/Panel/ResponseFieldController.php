<?php

namespace App\Http\Controllers\Panel;

use App\Models\ApiResponseField;
use App\Models\ApiService;
use App\Services\Admin\ResponseFieldService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResponseFieldController extends PanelController
{
    public function __construct(private readonly ResponseFieldService $responseFields) {}

    public function index(): View
    {
        return view('admin.response-fields.index', [
            'services' => $this->responseFields->services(),
        ]);
    }

    public function show(string $serviceKey): View
    {
        $service = ApiService::query()->where('service_key', $serviceKey)->firstOrFail();

        return view('admin.response-fields.show', [
            'service' => $service,
            'fields' => $this->responseFields->fields($serviceKey),
            'roles' => $this->responseFields->roles(),
            'matrix' => $this->responseFields->matrix($serviceKey),
        ]);
    }

    public function storeField(Request $request, string $serviceKey): RedirectResponse
    {
        $service = ApiService::query()->where('service_key', $serviceKey)->firstOrFail();
        $data = $request->validate([
            'field_key' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_.-]+$/'],
            'label' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $this->responseFields->saveField($service->service_key, $data);
        $this->audit('response_field.create', 'api_response_field', $serviceKey.':'.$data['field_key'], ['after' => $data], $request);

        return redirect()->route('panel.response-fields.show', $serviceKey)->with('status', 'Response field saved.');
    }

    public function updateField(Request $request, int $id): RedirectResponse
    {
        $field = ApiResponseField::query()->findOrFail($id);
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $before = $field->only(['label', 'sort_order', 'is_active']);
        $this->responseFields->saveField($field->service_key, $data + ['field_key' => $field->field_key], $field);
        $this->audit('response_field.update', 'api_response_field', (string) $field->id, ['before' => $before, 'after' => $data], $request);

        return redirect()->route('panel.response-fields.show', $field->service_key)->with('status', 'Response field updated.');
    }

    public function destroyField(Request $request, int $id): RedirectResponse
    {
        $field = ApiResponseField::query()->findOrFail($id);
        $serviceKey = $field->service_key;
        $payload = $field->only(['service_key', 'field_key', 'label']);
        $this->responseFields->deleteField($field);
        $this->audit('response_field.delete', 'api_response_field', (string) $id, ['before' => $payload], $request);

        return redirect()->route('panel.response-fields.show', $serviceKey)->with('status', 'Response field deleted.');
    }

    public function saveMatrix(Request $request, string $serviceKey): RedirectResponse
    {
        ApiService::query()->where('service_key', $serviceKey)->firstOrFail();
        $visible = (array) $request->input('visible', []);
        $this->responseFields->saveMatrix($serviceKey, $visible, $this->actor());
        $this->audit('response_field.matrix', 'api_response_role_field', $serviceKey, ['after' => $visible], $request);

        return redirect()->route('panel.response-fields.show', $serviceKey)->with('status', 'Visibility matrix saved.');
    }
}
