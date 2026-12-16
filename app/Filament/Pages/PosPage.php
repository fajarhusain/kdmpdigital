<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\SaleService;
use App\Modules\Retail\Support\Money;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Kasir (POS)';

    protected static ?string $title = 'Kasir Minimarket';

    protected static string|\UnitEnum|null $navigationGroup = 'Minimarket';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.pos';

    public ?int $warehouseId = null;

    public string $search = '';

    /** @var array<int, string> product_id => quantity */
    public array $cart = [];

    public string $discount = '0';

    public string $paid = '';

    public string $method = 'tunai';

    public string $reference = '';

    public ?int $lastSaleId = null;

    public string $idempotencyKey = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('retail.pos.use') ?? false;
    }

    public function mount(): void
    {
        $this->warehouseId = Warehouse::query()->where('is_active', true)->value('id');
        $this->idempotencyKey = (string) Str::uuid();
    }

    /** @return Collection<int, Product> */
    public function getProductsProperty()
    {
        $term = trim($this->search);

        if ($term === '') {
            return Product::query()->where('is_active', true)->orderBy('name')->limit(8)->get();
        }

        return Product::query()
            ->where('is_active', true)
            ->where(function ($query) use ($term): void {
                $query->where('name', 'like', '%'.$term.'%')
                    ->orWhere('sku', 'like', '%'.$term.'%')
                    ->orWhere('barcode', $term);
            })
            ->orderBy('name')
            ->limit(15)
            ->get();
    }

    public function addProduct(int $productId): void
    {
        $product = Product::query()->whereKey($productId)->where('is_active', true)->first();

        if ($product === null) {
            return;
        }

        $current = $this->cart[$productId] ?? '0';
        $this->cart[$productId] = bcadd((string) $current, '1', 3);
    }

    public function addByCode(): void
    {
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $product = Product::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('barcode', $term)->orWhere('sku', $term))
            ->first();

        if ($product !== null) {
            $this->addProduct($product->getKey());
            $this->search = '';
        }
    }

    public function removeItem(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    public function setQuantity(int $productId, mixed $quantity): void
    {
        $quantity = bcadd((string) $quantity, '0', 3);

        if (bccomp($quantity, '0', 3) <= 0) {
            $this->removeItem($productId);

            return;
        }

        $this->cart[$productId] = $quantity;
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->discount = '0';
        $this->paid = '';
        $this->reference = '';
        $this->idempotencyKey = (string) Str::uuid();
    }

    /** @return array<int, array{product: Product, quantity: string, subtotal: string}> */
    public function getCartItemsProperty(): array
    {
        if ($this->cart === []) {
            return [];
        }

        $products = Product::query()->whereIn('id', array_keys($this->cart))->get()->keyBy('id');
        $items = [];

        foreach ($this->cart as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product === null) {
                continue;
            }

            $items[] = [
                'product' => $product,
                'quantity' => (string) $quantity,
                'subtotal' => Money::fromCents(Money::multiplyCents(Money::toCents($product->sell_price), (string) $quantity)),
            ];
        }

        return $items;
    }

    public function getSubtotalProperty(): string
    {
        $cents = 0;

        foreach ($this->cartItems as $item) {
            $cents += Money::toCents($item['subtotal']);
        }

        return Money::fromCents($cents);
    }

    public function getTotalProperty(): string
    {
        $discountCents = Money::toCents($this->discount === '' ? '0' : $this->discount);
        $total = Money::toCents($this->subtotal) - $discountCents;

        return Money::fromCents(max(0, $total));
    }

    public function getChangeProperty(): string
    {
        $paid = $this->paid === '' ? 0 : Money::toCents($this->paid);

        return Money::fromCents(max(0, $paid - Money::toCents($this->total)));
    }

    public function checkout(): void
    {
        /** @var User $user */
        $user = auth()->user();

        if ($this->warehouseId === null) {
            Notification::make()->title('Pilih gudang terlebih dahulu.')->danger()->send();

            return;
        }

        $items = [];

        foreach ($this->cart as $productId => $quantity) {
            $items[] = ['product_id' => (int) $productId, 'quantity' => (string) $quantity];
        }

        $amount = $this->paid === '' ? $this->total : $this->paid;

        try {
            $sale = app(SaleService::class)->create(
                (int) $this->warehouseId,
                $items,
                [['method' => $this->method, 'amount' => $amount, 'reference' => $this->reference ?: null]],
                $this->idempotencyKey,
                $user,
                $this->discount === '' ? '0' : $this->discount,
            );
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Transaksi gagal')
                ->body(collect($exception->errors())->flatten()->first())
                ->danger()
                ->send();

            return;
        }

        $this->lastSaleId = $sale->getKey();
        $this->clearCart();

        Notification::make()
            ->title('Penjualan '.$sale->number.' tersimpan')
            ->body('Total Rp '.number_format((float) $sale->total, 0, ',', '.').' — kembalian Rp '.number_format((float) $sale->change_total, 0, ',', '.'))
            ->success()
            ->send();
    }
}
