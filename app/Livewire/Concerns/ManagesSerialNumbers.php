<?php

namespace App\Livewire\Concerns;

use App\Models\SerialNumber;
use App\Models\Stock;
use App\Models\StockLocation;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Serial numbers for the variants of the product open in the modal.
 * This never changes stock quantity (only StockService does). It only
 * records serial numbers for units that are already on hand.
 */
trait ManagesSerialNumbers
{
    #[Locked]
    public ?string $serialVariantId = null;
    public $s_location_id = '';
    public string $s_numbers = '';
    public string $s_warranty = '';
    public string $s_search = '';

    public function openSerials(string $variantId): void
    {
        $product = $this->findManageable($this->variantProductId);
        abort_unless($product->has_serial, 404);

        $variant = Variant::where('product_id', $product->id)->findOrFail($variantId);

        $this->resetVariantForm();
        $this->serialVariantId = $variant->id;

        $first = Stock::where('variant_id', $variant->id)->where('quantity', '>', 0)->first();
        $this->s_location_id = $first?->location_id ?? '';
    }

    public function closeSerials(): void
    {
        $this->reset(['serialVariantId', 's_location_id', 's_numbers', 's_warranty', 's_search']);
        $this->resetValidation();
    }

    public function saveSerials(): void
    {
        $product = $this->findManageable($this->variantProductId);
        abort_unless($product->has_serial, 404);
        $variant = Variant::where('product_id', $product->id)->findOrFail($this->serialVariantId);

        $this->validate([
            's_location_id' => ['required', 'integer'],
            's_numbers' => ['required', 'string'],
            's_warranty' => ['nullable', 'date'],
        ], [
            's_location_id.required' => __('Choose a location.'),
            's_numbers.required' => __('Enter at least one serial number.'),
        ]);

        // One serial per line (commas also work).
        $numbers = collect(preg_split('/[\r\n,]+/', $this->s_numbers))
            ->map(fn($n) => trim($n))
            ->filter(fn($n) => $n !== '')
            ->values();

        if ($numbers->isEmpty()) {
            $this->addError('s_numbers', __('Enter at least one serial number.'));

            return;
        }

        if ($numbers->contains(fn($n) => mb_strlen($n) > 100)) {
            $this->addError('s_numbers', __('A serial number cannot be longer than 100 characters.'));

            return;
        }

        $lower = $numbers->map(fn($n) => Str::lower($n));

        $error = DB::transaction(function () use ($product, $variant, $numbers, $lower) {
            // Lock the stock row so two users cannot pass the limit together.
            $stock = Stock::where('variant_id', $variant->id)
                ->where('location_id', $this->s_location_id)
                ->lockForUpdate()
                ->first();

            $duplicates = SerialNumber::where('variant_id', $variant->id)
                ->whereIn(DB::raw('lower(serial_number)'), $lower->all())
                ->pluck('serial_number')
                ->merge($lower->duplicates())
                ->unique();

            if ($duplicates->isNotEmpty()) {
                return __('Serial number already used: :list', ['list' => $duplicates->implode(', ')]);
            }

            $recorded = SerialNumber::where('variant_id', $variant->id)
                ->where('location_id', $this->s_location_id)
                ->whereIn('status', SerialNumber::ON_HAND)
                ->count();

            $free = max(0, (int) ($stock?->quantity ?? 0) - $recorded);

            if ($numbers->count() > $free) {
                return __('Only :free more serial number(s) can be added at this location. Receive stock first.', ['free' => $free]);
            }

            foreach ($numbers as $number) {
                SerialNumber::create([
                    'client_id' => $product->client_id,
                    'variant_id' => $variant->id,
                    'location_id' => $stock->location_id,
                    'serial_number' => $number,
                    'status' => SerialNumber::IN_STOCK,
                    'cost_price' => $variant->cost_price,
                    'warranty_expires_at' => $this->s_warranty ?: null,
                ]);
            }

            return null;
        });

        if ($error) {
            $this->addError('s_numbers', $error);
            $this->toast('error', $error);

            return;
        }

        $this->reset(['s_numbers', 's_warranty']);
        $this->toast('success', __(':count serial number(s) added.', ['count' => $numbers->count()]));
    }

    public function confirmDeleteSerial(string $id): void
    {
        $this->findManageable($this->variantProductId);
        $serial = SerialNumber::where('variant_id', $this->serialVariantId)->findOrFail($id);

        $this->confirm('delete-serial', __('Delete this serial number?'), $serial->serial_number, ['id' => $serial->id], danger: true);
    }

    #[On('delete-serial')]
    public function deleteSerial(string $id): void
    {
        $product = $this->findManageable($this->variantProductId);
        $variant = Variant::where('product_id', $product->id)->findOrFail($this->serialVariantId);

        // Only in-stock serials can be removed, so sales history stays.
        SerialNumber::where('variant_id', $variant->id)
            ->where('status', SerialNumber::IN_STOCK)
            ->findOrFail($id)
            ->delete();

        $this->toast('success', __('Serial number deleted.'));
    }

    /** Data for the serial number screen. */
    protected function serialViewData(): array
    {
        if (! $this->serialVariantId) {
            return ['serialVariant' => null];
        }

        $variant = Variant::with(['color', 'size'])
            ->where('product_id', $this->variantProductId)
            ->find($this->serialVariantId);

        if (! $variant) {
            return ['serialVariant' => null];
        }

        $stocks = Stock::where('variant_id', $variant->id)->get();
        $recorded = SerialNumber::where('variant_id', $variant->id)
            ->whereIn('status', SerialNumber::ON_HAND)
            ->get(['location_id'])
            ->countBy('location_id');

        $search = Str::lower(trim($this->s_search));
        $query = SerialNumber::where('variant_id', $variant->id)
            ->when($search !== '', fn($q) => $q->whereRaw('lower(serial_number) like ?', ["%{$search}%"]));

        return [
            'serialVariant' => $variant,
            'serialStocks' => $stocks,
            'serialRecorded' => $recorded,
            'serialLocationNames' => $this->locationNames($stocks->pluck('location_id')),
            'serialTotal' => (clone $query)->count(),
            'serials' => $query->latest()->limit(100)->get(),
        ];
    }

    protected function locationNames($ids)
    {
        return StockLocation::whereIn('id', $ids)->get()->mapWithKeys(function ($l) {
            $a = $l->getAttributes();

            return [$l->id => $a['name_en'] ?? $a['name'] ?? '#' . $l->id];
        });
    }
}
