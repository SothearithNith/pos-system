<?php

namespace App\Models;

use App\Http\Requests\Api\V1\StockOpeningRequest;
use App\Http\Resources\Api\V1\StockMovementResource;
use App\Models\Concerns\LogsActivity;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Builder;

class Supplier extends Model
{
    use LogsActivity;
    protected $fillable = [
        'client_id',
        'code',
        'name_en',
        'name_kh',
        'contact_person',
        'phone',
        'email',
        'address',
        'tin_no',
        'note',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    private const GENERAL_SUPPLIER_CODE = 'GS0000007';

    /** POST /stocks/opening */
    public function opening(StockOpeningRequest $request, StockService $service): JsonResponse
    {
        $data = $request->validated();

        // no supplier sent -> General Supplier (global, client_id NULL)
        $supplierId = $data['supplier_id']
            ?? Supplier::withoutGlobalScopes()
            ->whereNull('client_id')
            ->where('code', self::GENERAL_SUPPLIER_CODE)
            ->value('id');

        $movements = $service->opening(
            $request->user()->client_id,
            $data['location_id'],
            $data['items'],
            $request->user()->id,
            $supplierId,
        );

        $movements->load(['location', 'variant', 'supplier']);

        return StockMovementResource::collection($movements)->response()->setStatusCode(201);
    }
    public function scopeAvailableTo(Builder $query, ?int $clientId): Builder
    {
        // no client = platform user, sees everything
        return $query->when($clientId, fn($q) => $q->where(
            fn($w) => $w->where('client_id', $clientId)->orWhereNull('client_id')
        ));
    }

    public function isSystem(): bool
    {
        return $this->client_id === null
            && $this->code === \App\Livewire\Admin\Purchase\SupplierList::GENERAL_SUPPLIER_CODE;
    }
}
