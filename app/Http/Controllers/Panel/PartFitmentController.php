<?php

namespace App\Http\Controllers\Panel;

use App\Models\CarMake;
use App\Models\CarModel;
use App\Models\CarVariant;
use App\Models\Part;
use App\Models\PartFitment;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartFitmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartFitmentController extends PanelController
{
    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly PartFitmentService $fitments,
    ) {}

    public function index(Part $part): View
    {
        $variants = CarVariant::query()->with('carModel.make')->where('is_active', true)->orderByDesc('created_at')->get();

        return view('admin.parts.fitments.index', [
            'part' => $part,
            'fitments' => $this->fitments->listForPart($part->part_number),
            'makes' => CarMake::query()->where('is_active', true)->orderBy('name_en')->get(['make_id', 'name_en']),
            'models' => CarModel::query()->with('make')->where('is_active', true)->orderBy('name_en')->get(['model_id', 'make_id', 'name_en', 'class']),
            'variants' => $variants,
        ]);
    }

    public function store(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'fitment_level' => ['required', 'string', 'in:make,model,variant'],
            'make_id' => ['nullable', 'uuid', 'exists:car_makes,make_id'],
            'model_id' => ['nullable', 'uuid', 'exists:car_models,model_id'],
            'car_variant_id' => ['nullable', 'uuid', 'exists:car_variants,car_id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->fitments->link($part->part_number, $data, $this->actorResolver->optionalEmail($request));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('panel.parts.fitments.index', $part)->with('status', 'Car fitment linked.');
    }

    public function destroy(Request $request, Part $part, PartFitment $fitment): RedirectResponse
    {
        $this->fitments->unlink($part->part_number, $fitment, $this->actorResolver->optionalEmail($request));

        return redirect()->route('panel.parts.fitments.index', $part)->with('status', 'Car fitment unlinked.');
    }
}
