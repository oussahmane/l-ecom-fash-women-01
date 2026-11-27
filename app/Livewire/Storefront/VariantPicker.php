<?php

namespace App\Livewire\Storefront;

use App\Actions\Orders\PlaceOrder;
use App\Models\Commune;
use App\Models\ProductVariant;
use App\Models\Wilaya;
use App\Orders\OrderDraft;
use App\Rules\AlgerianMobileRule;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class VariantPicker extends Component
{
    public int $productId;

    public string $size = '';

    public string $colorCode = '';

    public int $quantity = 1;

    public string $fullName = '';

    public string $phone = '';

    public ?int $wilayaId = null;

    public ?int $communeId = null;

    public string $address = '';

    public string $note = '';

    public string $website = '';

    public string $idempotencyKey = '';

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $first = $this->variants()->sortBy('price')->first();
        $this->size = (string) ($first->size ?? '');
        $this->colorCode = (string) ($first->color_code ?? '');
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function updatedWilayaId(): void
    {
        $this->communeId = null;
        $this->resetValidation('communeId');
    }

    public function submit(): void
    {
        $this->validate();

        try {
            $order = app(PlaceOrder::class)->handle(new OrderDraft(
                productId: $this->productId,
                variantId: (int) $this->selected()?->id,
                quantity: $this->quantity,
                fullName: $this->fullName,
                phone: $this->phone,
                wilayaId: (int) $this->wilayaId,
                communeId: (int) $this->communeId,
                address: $this->address,
                note: $this->note !== '' ? $this->note : null,
                idempotencyKey: $this->idempotencyKey,
                locale: app()->getLocale(),
                ip: (string) request()->ip(),
                attribution: session('attribution', []),
                honeypot: $this->website !== '' ? $this->website : null,
            ));
        } catch (ValidationException $exception) {
            $map = [
                'full_name' => 'fullName',
                'wilaya_id' => 'wilayaId',
                'commune_id' => 'communeId',
            ];
            $messages = [];

            foreach ($exception->errors() as $key => $errors) {
                $messages[$map[$key] ?? $key] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }

        $this->redirect(route('storefront.confirmation', [
            'locale' => app()->getLocale(),
            'token' => $order->access_token,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $max = (int) config('commerce.max_quantity', 5);

        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$max],
            'fullName' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['required', 'string', new AlgerianMobileRule],
            'wilayaId' => ['required', 'integer'],
            'communeId' => ['required', 'integer'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
            'website' => ['prohibited'],
        ];
    }

    public function render(): View
    {
        $variants = $this->variants();
        $selected = $this->selected();
        $wilayas = Wilaya::query()->deliverable()->orderBy('sort_order')->get();
        $wilaya = $wilayas->firstWhere('id', $this->wilayaId);
        $communes = $this->wilayaId === null
            ? new Collection
            : Commune::query()->where('wilaya_id', $this->wilayaId)->where('is_active', true)->orderBy('slug')->get();
        $unit = $selected?->price;
        $subtotal = $unit !== null ? Money::multiply((string) $unit, max(1, $this->quantity)) : null;
        $fee = $wilaya?->canDeliver() ? (string) $wilaya->delivery_fee : null;
        $total = ($subtotal !== null && $fee !== null) ? Money::add($subtotal, $fee) : null;
        $availableColors = $variants->where('size', $this->size)->pluck('color_code');

        return view('livewire.storefront.variant-picker', [
            'variants' => $variants,
            'selected' => $selected,
            'sizes' => $variants->pluck('size')->unique()->values(),
            'colors' => $variants->unique('color_code')->values(),
            'availableColors' => $availableColors,
            'wilayas' => $wilayas,
            'communes' => $communes,
            'subtotal' => $subtotal,
            'fee' => $fee,
            'total' => $total,
            'maxQuantity' => (int) config('commerce.max_quantity', 5),
        ]);
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    private function variants(): Collection
    {
        return ProductVariant::query()
            ->where('product_id', $this->productId)
            ->where('is_active', true)
            ->orderBy('price')
            ->orderBy('size')
            ->get();
    }

    private function selected(): ?ProductVariant
    {
        return $this->variants()->first(fn (ProductVariant $variant): bool => $variant->size === $this->size && $variant->color_code === $this->colorCode);
    }
}
