<x-filament-panels::page>
    <style>
        .pos-grid { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); }
        @media (max-width: 900px) { .pos-grid { grid-template-columns: 1fr; } }
        .pos-card { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem; }
        .dark .pos-card { background: #1f2937; border-color: #374151; }
        .pos-title { font-weight: 600; font-size: .95rem; margin-bottom: .5rem; color: #123B70; }
        .dark .pos-title { color: #93c5fd; }
        .pos-input { width: 100%; border: 1px solid #cbd5e1; border-radius: .5rem; padding: .5rem .625rem; font-size: .875rem; }
        .pos-list { display: flex; flex-direction: column; gap: .375rem; max-height: 18rem; overflow-y: auto; margin-top: .5rem; }
        .pos-item { display: flex; justify-content: space-between; align-items: center; gap: .5rem; border: 1px solid #e2e8f0; border-radius: .5rem; padding: .5rem .625rem; }
        .pos-btn { background: #2563EB; color: #fff; border-radius: .5rem; padding: .5rem .75rem; font-size: .8rem; font-weight: 600; }
        .pos-btn:hover { background: #1d4ed8; }
        .pos-btn-muted { background: #e2e8f0; color: #1e293b; }
        .pos-btn-danger { background: #dc2626; color: #fff; }
        .pos-table { width: 100%; border-collapse: collapse; font-size: .8rem; }
        .pos-table th, .pos-table td { text-align: left; padding: .375rem .25rem; border-bottom: 1px solid #e2e8f0; }
        .pos-table td.right, .pos-table th.right { text-align: right; }
        .pos-total { display: flex; justify-content: space-between; font-size: .9rem; padding: .25rem 0; }
        .pos-total.grand { font-weight: 700; font-size: 1.05rem; color: #123B70; }
        .dark .pos-total.grand { color: #93c5fd; }
        .pos-row { display: flex; gap: .5rem; }
        .pos-row > * { flex: 1; }
    </style>

    <div class="pos-grid">
        <div class="pos-card">
            <div class="pos-title">Cari Produk</div>
            <div class="pos-row">
                <input class="pos-input" type="text" placeholder="Nama, SKU, atau scan barcode lalu Enter" wire:model.live="search" wire:keydown.enter="addByCode">
                <button class="pos-btn" wire:click="addByCode" type="button">Tambah</button>
            </div>

            <div class="pos-list">
                @foreach ($this->products as $product)
                    <div class="pos-item" wire:key="produk-{{ $product->id }}">
                        <div>
                            <div style="font-weight:600">{{ $product->name }}</div>
                            <div style="font-size:.75rem;color:#64748b">{{ $product->sku }} · Rp {{ number_format((float) $product->sell_price, 0, ',', '.') }}</div>
                        </div>
                        <button class="pos-btn" type="button" wire:click="addProduct({{ $product->id }})">+</button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="pos-card">
            <div class="pos-title">Keranjang</div>

            <table class="pos-table">
                <thead>
                    <tr><th>Produk</th><th class="right">Qty</th><th class="right">Subtotal</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($this->cartItems as $item)
                        <tr wire:key="cart-{{ $item['product']->id }}">
                            <td>{{ $item['product']->name }}</td>
                            <td class="right" style="width:5rem">
                                <input class="pos-input" type="number" step="0.001" min="0" value="{{ $item['quantity'] }}"
                                       wire:change="setQuantity({{ $item['product']->id }}, $event.target.value)">
                            </td>
                            <td class="right">Rp {{ number_format((float) $item['subtotal'], 0, ',', '.') }}</td>
                            <td class="right"><button class="pos-btn pos-btn-danger" type="button" wire:click="removeItem({{ $item['product']->id }})">×</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#64748b">Keranjang masih kosong.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div style="margin-top:.75rem">
                <div class="pos-title">Gudang</div>
                <select class="pos-input" wire:model="warehouseId">
                    @foreach (\App\Modules\Retail\Models\Warehouse::query()->where('is_active', true)->get() as $warehouse)
                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pos-row" style="margin-top:.75rem">
                <div>
                    <div class="pos-title">Diskon (Rp)</div>
                    <input class="pos-input" type="number" min="0" step="1" wire:model.live="discount">
                </div>
                <div>
                    <div class="pos-title">Metode</div>
                    <select class="pos-input" wire:model="method">
                        <option value="tunai">Tunai</option>
                        <option value="non_tunai">Non-tunai</option>
                    </select>
                </div>
            </div>

            <div class="pos-row" style="margin-top:.75rem">
                <div>
                    <div class="pos-title">Dibayar (Rp)</div>
                    <input class="pos-input" type="number" min="0" step="1" wire:model.live="paid" placeholder="{{ $this->total }}">
                </div>
                <div>
                    <div class="pos-title">Referensi non-tunai</div>
                    <input class="pos-input" type="text" wire:model="reference" placeholder="opsional">
                </div>
            </div>

            <div style="margin-top:.75rem">
                <div class="pos-total"><span>Subtotal</span><span>Rp {{ number_format((float) $this->subtotal, 0, ',', '.') }}</span></div>
                <div class="pos-total"><span>Diskon</span><span>Rp {{ number_format((float) ($discount === '' ? 0 : $discount), 0, ',', '.') }}</span></div>
                <div class="pos-total grand"><span>Total</span><span>Rp {{ number_format((float) $this->total, 0, ',', '.') }}</span></div>
                <div class="pos-total"><span>Kembalian</span><span>Rp {{ number_format((float) $this->change, 0, ',', '.') }}</span></div>
            </div>

            <div class="pos-row" style="margin-top:.75rem">
                <button class="pos-btn pos-btn-muted" type="button" wire:click="clearCart">Kosongkan</button>
                <button class="pos-btn" type="button" wire:click="checkout" @disabled($this->cartItems === [])>Bayar</button>
            </div>

            @if ($lastSaleId)
                <div style="margin-top:.75rem;font-size:.8rem">
                    <a class="pos-btn" style="display:inline-block" href="{{ route('retail.receipt', $lastSaleId) }}" target="_blank">Cetak struk terakhir</a>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
