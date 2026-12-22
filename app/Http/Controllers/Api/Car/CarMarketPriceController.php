<?php

namespace App\Http\Controllers\Api\Car;

use App\Http\Controllers\ResponseController;
use App\Http\Requests\Car\CarMarketPriceQuoteRequest;
use App\Http\Requests\Car\StoreCarMarketPriceRequest;
use App\Http\Resources\Car\CarMarketPriceResource;
use App\Models\CarMarketPrice;
use App\Models\CarVariant;
use App\Services\Parts\ActorResolver;
use App\Services\Pricing\CarMarketPriceQuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CarMarketPriceController extends ResponseController
{
    public function __construct(
        private readonly ActorResolver $actorResolver,
        private readonly CarMarketPriceQuoteService $quoteService,
    ) {}

    public function index(Request $request, CarVariant $carVariant): JsonResponse
    {
        $perPage = max(1, min($request->integer('per_page', 15), 100));

        $prices = CarMarketPrice::query()
            ->where('car_id', $carVariant->car_id)
            ->when($request->filled('year'), fn ($q) => $q->where('year', (int) $request->integer('year')))
            ->orderByDesc('priced_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return $this->paginated($prices->through(fn (CarMarketPrice $price) => (new CarMarketPriceResource($price))->resolve()));
    }

    public function store(StoreCarMarketPriceRequest $request, CarVariant $carVariant): JsonResponse
    {
        $data = $request->validated();
        $data['car_id'] = $carVariant->car_id;
        $data['created_by'] = $this->actorResolver->requireEmail($request);
        $data['currency_code'] = $data['currency_code'] ?? 'SAR';
        $data['created_at'] = now();

        $price = CarMarketPrice::query()->create($data);

        return $this->created((new CarMarketPriceResource($price))->resolve(), 'Car market price created successfully');
    }

    public function quote(CarMarketPriceQuoteRequest $request): JsonResponse
    {
        try {
            $rows = $this->quoteService->quote($request->validated());
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $message = collect($errors)->flatten()->first() ?? 'Validation failed';

            return $this->error($message, 422, $errors);
        }

        return $this->success($rows, 'Success');
    }
}
