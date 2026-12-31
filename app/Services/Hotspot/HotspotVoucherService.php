<?php

namespace App\Services\Hotspot;

use App\Contracts\RouterGateway;
use App\Jobs\SyncHotspotVoucherToRouterJob;
use App\Models\HotspotVoucher;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\User;
use App\Models\VoucherBatch;
use App\Models\VoucherPackage;
use App\Models\VoucherReseller;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class HotspotVoucherService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly RouterGateway $gateway,
    ) {}

    /**
     * Generate batch voucher hotspot secara massal (maks 500 per batch).
     */
    public function generateBatch(
        VoucherPackage $package,
        int $quantity,
        ?Router $router = null,
        ?VoucherReseller $reseller = null,
        ?User $creator = null,
        string $prefix = '',
        int $codeLength = 6,
        bool $samePassword = true,
        bool $syncToRouter = false,
        ?string $notes = null,
    ): VoucherBatch {
        if ($quantity < 1 || $quantity > 500) {
            throw new InvalidArgumentException('Jumlah voucher per batch harus antara 1 sampai 500.');
        }

        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?? '');
        $codeLength = max(4, min(12, $codeLength));

        $batch = DB::transaction(function () use ($package, $quantity, $router, $reseller, $creator, $prefix, $codeLength, $samePassword, $notes): VoucherBatch {
            $batch = VoucherBatch::query()->create([
                'router_id' => $router?->id,
                'voucher_package_id' => $package->id,
                'reseller_id' => $reseller?->id,
                'quantity' => $quantity,
                'unit_price' => (int) $package->price,
                'unit_reseller_price' => (int) $package->reseller_price,
                'created_by' => $creator?->id,
                'notes' => $notes,
                'synced_to_router' => false,
            ]);

            $expiresAt = $package->validity_days > 0
                ? now()->addDays((int) $package->validity_days)
                : null;

            $generated = [];
            $rows = [];
            $now = now();

            while (count($rows) < $quantity) {
                $username = $prefix.$this->randomCode($codeLength);
                if (isset($generated[$username])) {
                    continue;
                }
                if (HotspotVoucher::query()->where('username', $username)->exists()) {
                    continue;
                }

                $generated[$username] = true;
                $rows[] = [
                    'batch_id' => $batch->id,
                    'router_id' => $router?->id,
                    'voucher_package_id' => $package->id,
                    'reseller_id' => $reseller?->id,
                    'username' => $username,
                    'password' => $samePassword ? $username : $this->randomCode(6),
                    'status' => $reseller ? 'sold' : 'available',
                    'price' => (int) $package->price,
                    'reseller_price' => (int) $package->reseller_price,
                    'expires_at' => $expiresAt,
                    'sold_at' => $reseller ? $now : null,
                    'router_synced' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                HotspotVoucher::query()->insert($chunk);
            }

            return $batch->fresh(['package', 'reseller', 'router']);
        });

        if ($syncToRouter && $router) {
            SyncHotspotVoucherToRouterJob::dispatch($batch->id, $creator?->id);
        }

        return $batch;
    }

    /**
     * Sinkronkan seluruh voucher dalam batch yang belum tersinkron ke router MikroTik.
     *
     * @return array{synced: int, failed: int, message: string}
     */
    public function syncBatchToRouter(VoucherBatch $batch, ?User $actor = null): array
    {
        $batch->loadMissing(['router', 'package']);
        $router = $batch->router;
        if (! $router || ! $batch->package) {
            return ['synced' => 0, 'failed' => 0, 'message' => 'Batch belum memiliki router atau paket voucher.'];
        }

        $prefix = (string) ($router->managed_comment_prefix ?: 'TantriCell');
        $uptimeLimit = $batch->package->duration_hours.'h00m00s';
        $comment = "{$prefix}:VCH:{$batch->code}";

        $synced = 0;
        $failed = 0;
        $lastMessage = '';
        $lastSimulated = true;

        $vouchers = $batch->vouchers()
            ->where('router_synced', false)
            ->whereNotIn('status', ['expired', 'disabled'])
            ->get();

        foreach ($vouchers as $voucher) {
            $res = $this->gateway->createHotspotUser(
                $router,
                $voucher->username,
                $voucher->password,
                $batch->package->mikrotik_profile,
                $uptimeLimit,
                $comment,
            );

            $lastMessage = $res['message'];
            $lastSimulated = (bool) ($res['simulated'] ?? false);

            if ($res['success']) {
                $voucher->update(['router_synced' => true, 'router_sync_error' => null]);
                $synced++;
            } else {
                $voucher->update(['router_sync_error' => $res['message']]);
                $failed++;

                // Hentikan loop bila router menolak karena BACA SAJA
                if (str_contains($res['message'], 'BACA SAJA')) {
                    break;
                }
            }
        }

        if ($synced > 0 && $failed === 0) {
            $batch->update(['synced_to_router' => true]);
        }

        RouterLog::query()->create([
            'router_id' => $router->id,
            'customer_id' => null,
            'pppoe_username' => null,
            'action' => 'hotspot_sync_batch',
            'simulated' => $lastSimulated,
            'result' => $failed === 0 ? 'success' : 'failed',
            'message' => "Batch {$batch->code}: {$synced} tersinkron, {$failed} gagal. {$lastMessage}",
            'executed_by' => $actor?->id,
            'created_at' => now(),
        ]);

        return ['synced' => $synced, 'failed' => $failed, 'message' => $lastMessage];
    }

    public function markSold(HotspotVoucher $voucher, ?VoucherReseller $reseller = null): HotspotVoucher
    {
        $voucher->update([
            'status' => 'sold',
            'reseller_id' => $reseller?->id ?? $voucher->reseller_id,
            'sold_at' => $voucher->sold_at ?? now(),
        ]);

        return $voucher->fresh();
    }

    /**
     * Nonaktifkan voucher (di web & di router bila sudah tersinkron; tidak pernah menghapus).
     */
    public function disableVoucher(HotspotVoucher $voucher, ?User $actor = null): array
    {
        $voucher->update(['status' => 'disabled']);

        if (! $voucher->router_id || ! $voucher->router_synced) {
            return ['success' => true, 'message' => "Voucher {$voucher->username} dinonaktifkan di web."];
        }

        $voucher->loadMissing('router');
        $prefix = (string) ($voucher->router->managed_comment_prefix ?: 'TantriCell');
        $res = $this->gateway->disableHotspotUser($voucher->router, $voucher->username, $prefix);

        RouterLog::query()->create([
            'router_id' => $voucher->router_id,
            'customer_id' => null,
            'pppoe_username' => $voucher->username,
            'action' => 'hotspot_disable',
            'simulated' => $res['simulated'],
            'result' => $res['success'] ? 'success' : 'failed',
            'message' => $res['message'],
            'executed_by' => $actor?->id,
            'created_at' => now(),
        ]);

        return $res;
    }

    public function expireOverdueVouchers(): int
    {
        return HotspotVoucher::query()
            ->whereIn('status', ['available', 'sold'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);
    }

    /**
     * Ringkasan penjualan voucher hotspot per paket & per reseller.
     *
     * @return array<string, mixed>
     */
    public function salesReport(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $base = HotspotVoucher::query();
        if ($from) {
            $base->where('created_at', '>=', $from->copy()->startOfDay());
        }
        if ($to) {
            $base->where('created_at', '<=', $to->copy()->endOfDay());
        }

        $soldQuery = (clone $base)->whereIn('status', ['sold', 'used']);
        $grossRevenue = (int) (clone $soldQuery)->sum('price');
        $resellerRevenue = (int) (clone $soldQuery)->whereNotNull('reseller_id')->sum('reseller_price');
        $directRevenue = (int) (clone $soldQuery)->whereNull('reseller_id')->sum('price');
        $resellerRetail = (int) (clone $soldQuery)->whereNotNull('reseller_id')->sum('price');

        $byReseller = VoucherReseller::query()
            ->withCount([
                'vouchers as sold_count' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from->copy()->startOfDay()))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to->copy()->endOfDay())),
            ])
            ->withSum([
                'vouchers as reseller_total' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from->copy()->startOfDay()))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to->copy()->endOfDay())),
            ], 'reseller_price')
            ->withSum([
                'vouchers as retail_total' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from->copy()->startOfDay()))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to->copy()->endOfDay())),
            ], 'price')
            ->orderByDesc('sold_count')
            ->get();

        $byPackage = VoucherPackage::query()
            ->withCount([
                'vouchers as available_count' => fn ($q) => $q->where('status', 'available'),
                'vouchers as sold_count' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from->copy()->startOfDay()))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to->copy()->endOfDay())),
            ])
            ->withSum([
                'vouchers as revenue_total' => fn ($q) => $q->whereIn('status', ['sold', 'used'])
                    ->when($from, fn ($qq) => $qq->where('created_at', '>=', $from->copy()->startOfDay()))
                    ->when($to, fn ($qq) => $qq->where('created_at', '<=', $to->copy()->endOfDay())),
            ], 'price')
            ->orderBy('price')
            ->get();

        return [
            'total_generated' => (clone $base)->count(),
            'total_available' => (clone $base)->where('status', 'available')->count(),
            'total_sold' => (clone $base)->whereIn('status', ['sold', 'used'])->count(),
            'total_expired' => (clone $base)->where('status', 'expired')->count(),
            'gross_revenue' => $grossRevenue,
            'net_owner_revenue' => $directRevenue + $resellerRevenue,
            'reseller_margin' => max(0, $resellerRetail - $resellerRevenue),
            'by_reseller' => $byReseller,
            'by_package' => $byPackage,
        ];
    }

    private function randomCode(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }
}
