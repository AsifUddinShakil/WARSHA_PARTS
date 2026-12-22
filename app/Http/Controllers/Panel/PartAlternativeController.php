<?php

namespace App\Http\Controllers\Panel;

use App\Models\Part;
use App\Models\PartAlternative;
use App\Services\Parts\ActorResolver;
use App\Services\Parts\PartLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartAlternativeController extends PanelController
{
    public function __construct(private readonly ActorResolver $actorResolver, private readonly PartLogger $logger) {}

    public function index(Part $part): View
    {
        $links = $this->loadLinks($part);

        $alternatives = $links->map(function (PartAlternative $link) use ($part) {
            $other = $link->part_number_a === $part->part_number ? $link->partB : $link->partA;

            return (object) [
                'part_number' => $other?->part_number ?? ($link->part_number_a === $part->part_number ? $link->part_number_b : $link->part_number_a),
                'name_en' => $other?->name_en,
                'name_ar' => $other?->name_ar,
                'is_active' => $other?->is_active,
                'created_by' => $link->created_by,
                'created_at' => $link->created_at,
            ];
        });

        return view('admin.parts.alternatives.index', [
            'part' => $part,
            'alternatives' => $alternatives,
            'allParts' => Part::query()->where('part_number', '!=', $part->part_number)->orderBy('part_number')->get(['part_number', 'name_en']),
        ]);
    }

    public function store(Request $request, Part $part): RedirectResponse
    {
        $data = $request->validate([
            'alternative_part_number' => ['required', 'string', 'max:255', 'exists:parts,part_number'],
        ]);

        $otherNumber = (string) $data['alternative_part_number'];
        if ($otherNumber === $part->part_number) {
            return back()->withErrors(['alternative_part_number' => 'A part cannot be an alternative of itself.'])->withInput();
        }

        [$a, $b] = PartAlternative::canonicalPair($part->part_number, $otherNumber);
        $exists = PartAlternative::query()->where('part_number_a', $a)->where('part_number_b', $b)->exists();
        if ($exists) {
            return back()->withErrors(['alternative_part_number' => 'These parts are already linked as alternatives.'])->withInput();
        }

        $this->logger->linkAlternative($part->part_number, $otherNumber, $this->actorResolver->requireEmail($request));

        return back()->with('status', 'Alternative part linked.');
    }

    public function destroy(Request $request, Part $part, string $alternative): RedirectResponse
    {
        $other = Part::query()->where('part_number', $alternative)->firstOrFail();
        if ($other->part_number === $part->part_number) {
            abort(404);
        }

        $deleted = $this->logger->unlinkAlternative($part->part_number, $other->part_number, $this->actorResolver->requireEmail($request));
        if (! $deleted) {
            abort(404);
        }

        return back()->with('status', 'Alternative part unlinked.');
    }

    private function loadLinks(Part $part)
    {
        return PartAlternative::query()
            ->with(['partA', 'partB'])
            ->where('part_number_a', $part->part_number)
            ->orWhere('part_number_b', $part->part_number)
            ->orderBy('part_number_a')
            ->orderBy('part_number_b')
            ->get();
    }
}
