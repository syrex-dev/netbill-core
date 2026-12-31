<x-filament-panels::page>
    <div class="grid grid-cols-1 gap-6">
        {{-- Ekspor Pelanggan --}}
        <x-filament::section>
            <x-slot name="heading">
                Ekspor Data Pelanggan (.xlsx)
            </x-slot>
            <x-slot name="description">
                Unduh data pelanggan dalam format Excel sesuai filter dan hak akses wilayah Anda.
            </x-slot>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Status</label>
                    <select
                        wire:model.live="customerStatus"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <option value="">Semua status</option>
                        @foreach ($this->statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Wilayah</label>
                    <select
                        wire:model.live="customerAreaId"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <option value="">Semua wilayah</option>
                        @foreach ($this->areas as $area)
                            <option value="{{ $area->id }}">{{ $area->display_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Paket</label>
                    <select
                        wire:model.live="customerPackageId"
                        class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <option value="">Semua paket</option>
                        @foreach ($this->packages as $package)
                            <option value="{{ $package->id }}">{{ $package->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <x-filament::button tag="a" href="{{ $this->customerExportUrl }}" icon="heroicon-o-arrow-down-tray">
                    Unduh Excel Pelanggan
                </x-filament::button>
            </div>
        </x-filament::section>

        @if (auth()->user()?->can('invoices.view'))
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {{-- Ekspor Tagihan --}}
                <x-filament::section>
                    <x-slot name="heading">
                        Ekspor Data Tagihan (.xlsx)
                    </x-slot>
                    <x-slot name="description">
                        Filter berdasarkan status dan periode tagihan (format YYYY-MM).
                    </x-slot>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Status</label>
                            <select
                                wire:model.live="invoiceStatus"
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                            >
                                <option value="">Semua status</option>
                                @foreach ($this->invoiceStatusOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Periode (YYYY-MM)</label>
                            <input
                                type="month"
                                wire:model.live="invoicePeriod"
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                            />
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-filament::button tag="a" href="{{ $this->invoiceExportUrl }}" icon="heroicon-o-arrow-down-tray">
                            Unduh Excel Tagihan
                        </x-filament::button>
                    </div>
                </x-filament::section>

                {{-- Ekspor Pembayaran --}}
                @if (auth()->user()?->can('payments.record') || auth()->user()?->can('payments.record_cash'))
                    <x-filament::section>
                        <x-slot name="heading">
                            Ekspor Data Pembayaran (.xlsx)
                        </x-slot>
                        <x-slot name="description">
                            Filter berdasarkan metode dan rentang tanggal bayar.
                        </x-slot>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Metode</label>
                                <select
                                    wire:model.live="paymentMethod"
                                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                                >
                                    <option value="">Semua</option>
                                    @foreach ($this->paymentMethodOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Dari</label>
                                <input
                                    type="date"
                                    wire:model.live="paymentFrom"
                                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Sampai</label>
                                <input
                                    type="date"
                                    wire:model.live="paymentTo"
                                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                                />
                            </div>
                        </div>

                        <div class="mt-4">
                            <x-filament::button tag="a" href="{{ $this->paymentExportUrl }}" icon="heroicon-o-arrow-down-tray">
                                Unduh Excel Pembayaran
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
