<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SerialNumber;
use App\Models\Stock;
use App\Models\Variant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Records serial numbers for units already in stock. Never changes quantity. */
class SerialNumberController extends Controller
{
    private function serialVariant(Variant $variant): Variant
    {
        $id = request()->user()->client_id;
        abort_if($id && (int) $variant->product?->client_id !== (int) $id, 404);
        abort_unless($variant->product?->has_serial, 404);

        return $variant;
    }

    public function index(Request $request, Variant $variant)
    {
        $this->serialVariant($variant);
        $search = Str::lower(trim((string) $request->search));

        $serials = SerialNumber::where('variant_id', $variant->id)
            ->when($search !== '', fn($q) => $q->whereRaw('lower(serial_number) like ?', ["%{$search}%"]))
            ->latest()
            ->paginate(min(100, max(1, $request->integer('per_page', 50))));

        return response()->json($serials);
    }

    public function store(Request $request, Variant $variant)
    {
        $this->serialVariant($variant);

        $data = $request->validate([
            'location_id' => ['required', 'integer'],
            'serial_numbers' => ['required', 'array', 'min:1', 'max:500'],
            'serial_numbers.*' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'warranty_expires_at' => ['nullable', 'date'],
        ]);

        $numbers = collect($data['serial_numbers'])->map(fn($n) => trim($n));

        DB::transaction(function () use ($variant, $data, $numbers) {
            $stock = Stock::where('variant_id', $variant->id)
                ->where('location_id', $data['location_id'])
                ->lockForUpdate()->first();

            $used = SerialNumber::where('variant_id', $variant->id)
                ->whereIn(DB::raw('lower(serial_number)'), $numbers->map(fn($n) => Str::lower($n))->all())
                ->pluck('serial_number');
            abort_if($used->isNotEmpty(), 422, 'Serial number already used: ' . $used->implode(', '));

            $recorded = SerialNumber::where('variant_id', $variant->id)
                ->where('location_id', $data['location_id'])
                ->whereIn('status', SerialNumber::ON_HAND)->count();
            $free = max(0, (int) ($stock?->quantity ?? 0) - $recorded);
            abort_if($numbers->count() > $free, 422, "Only {$free} more serial number(s) can be added here. Receive stock first.");

            foreach ($numbers as $number) {
                SerialNumber::create([
                    'client_id' => $variant->product->client_id,
                    'variant_id' => $variant->id,
                    'location_id' => $stock->location_id,
                    'serial_number' => $number,
                    'status' => SerialNumber::IN_STOCK,
                    'cost_price' => $variant->cost_price,
                    'warranty_expires_at' => $data['warranty_expires_at'] ?? null,
                ]);
            }
        });

        return response()->json(['message' => $numbers->count() . ' serial number(s) added.'], 201);
    }

    public function destroy(Variant $variant, string $serial)
    {
        $this->serialVariant($variant);

        // only in-stock serials, so sales history stays
        SerialNumber::where('variant_id', $variant->id)
            ->where('status', SerialNumber::IN_STOCK)
            ->findOrFail($serial)->delete();

        return response()->json(['message' => 'Serial number deleted.']);
    }
}
