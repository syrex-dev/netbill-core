<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\Portal\CustomerPortalAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerPortalController extends Controller
{
    private const SESSION_KEY = 'portal_customer_id';

    public function showLogin(Request $request, CustomerPortalAuthService $auth): View|RedirectResponse
    {
        if ($this->portalCustomer($request)) {
            return redirect()->route('portal.dashboard');
        }

        $isSim = $auth->isDevSimulation();

        return view('portal.login', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
            'phone' => (string) session('portal_otp_phone', ''),
            'otpRequested' => (bool) session('portal_otp_requested', false),
            'isSimulation' => $isSim,
            'devOtp' => $isSim ? session('portal_dev_otp') : null,
        ]);
    }

    public function requestOtp(Request $request, CustomerPortalAuthService $auth): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $res = $auth->requestOtp($validated['phone']);

        if (! $res['sent'] && empty($res['cooldown'])) {
            return back()->withErrors(['phone' => $res['message']])->withInput();
        }

        session([
            'portal_otp_phone' => $validated['phone'],
            'portal_otp_requested' => true,
        ]);

        if ($auth->isDevSimulation() && ! empty($res['dev_otp'])) {
            session()->flash('portal_dev_otp', $res['dev_otp']);
        } elseif ($auth->isDevSimulation() && empty($res['cooldown'])) {
            session()->forget('portal_dev_otp');
        }

        return back()->with($res['sent'] ? 'status' : 'error', $res['message']);
    }

    public function verifyOtp(Request $request, CustomerPortalAuthService $auth): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'string', 'size:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.size' => 'Kode OTP harus 6 digit.',
        ]);

        $customer = $auth->verifyOtp($validated['phone'], $validated['code']);
        if (! $customer) {
            return back()->withErrors(['code' => 'Kode OTP salah atau sudah kedaluwarsa.'])->withInput();
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $customer->id);
        $request->session()->forget(['portal_otp_phone', 'portal_otp_requested', 'portal_dev_otp']);

        return redirect()->route('portal.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_KEY, 'portal_otp_phone', 'portal_otp_requested', 'portal_dev_otp']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->with('status', 'Anda telah keluar dari Portal Pelanggan.');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        $customer = $this->portalCustomer($request);
        if (! $customer) {
            return redirect()->route('portal.login');
        }

        $customer->load(['package', 'area']);

        $openInvoices = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->orderBy('due_date')
            ->get();

        $allInvoices = Invoice::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('due_date')
            ->limit(12)
            ->get();

        $payments = Payment::query()
            ->where('customer_id', $customer->id)
            ->whereNull('voided_at')
            ->orderByDesc('paid_at')
            ->limit(12)
            ->get();

        $confirmations = PaymentConfirmation::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $tickets = Ticket::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $packageRequests = PackageChangeRequest::query()
            ->with(['currentPackage', 'requestedPackage'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $packages = Package::query()->where('is_active', true)->orderBy('speed_mbps')->get();

        $linkedCustomers = Customer::query()
            ->with('area')
            ->where('phone', $customer->phone)
            ->whereIn('status', [\App\Enums\CustomerStatus::Active->value, \App\Enums\CustomerStatus::Isolated->value])
            ->orderBy('id')
            ->get();

        return view('portal.dashboard', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
            'bankAccounts' => (string) Setting::getValue('billing.bank_accounts', ''),
            'doorToDoorNote' => (string) Setting::getValue(
                'billing.door_to_door_note',
                'Pembayaran dapat dilakukan melalui tim penagihan (kolektor) langsung ke rumah atau transfer manual ke rekening resmi usaha.'
            ),
            'customer' => $customer,
            'linkedCustomers' => $linkedCustomers,
            'openInvoices' => $openInvoices,
            'allInvoices' => $allInvoices,
            'payments' => $payments,
            'confirmations' => $confirmations,
            'tickets' => $tickets,
            'packageRequests' => $packageRequests,
            'packages' => $packages,
        ]);
    }

    public function switchAccount(Request $request): RedirectResponse
    {
        $customer = $this->portalCustomer($request);
        if (! $customer) {
            return redirect()->route('portal.login');
        }

        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
        ]);

        $target = Customer::query()
            ->whereKey((int) $validated['customer_id'])
            ->where('phone', $customer->phone)
            ->whereIn('status', [\App\Enums\CustomerStatus::Active->value, \App\Enums\CustomerStatus::Isolated->value])
            ->first();

        abort_unless($target !== null, 403, 'Akun layanan tidak terhubung dengan nomor WhatsApp Anda.');

        $request->session()->put(self::SESSION_KEY, $target->id);

        return redirect()->route('portal.dashboard')->with('status', "Berhasil beralih ke akun {$target->name} ({$target->code}).");
    }

    public function confirmTransfer(Request $request): RedirectResponse
    {
        $customer = $this->portalCustomer($request);
        if (! $customer) {
            return redirect()->route('portal.login');
        }

        $validated = $request->validate([
            'invoice_id' => ['nullable', 'integer'],
            'amount' => ['required', 'integer', 'min:1000'],
            'bank_name' => ['required', 'string', 'max:60'],
            'sender_name' => ['required', 'string', 'max:100'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Nominal transfer wajib diisi.',
            'proof.required' => 'Bukti transfer wajib diunggah.',
            'proof.mimes' => 'Format bukti harus JPG, PNG, WEBP, atau PDF.',
            'proof.max' => 'Ukuran bukti maksimal 4 MB.',
        ]);

        $invoiceId = null;
        if (! empty($validated['invoice_id'])) {
            $invoiceId = Invoice::query()
                ->where('customer_id', $customer->id)
                ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                ->whereKey((int) $validated['invoice_id'])
                ->value('id');
        }

        $path = $request->file('proof')->store("portal-proofs/{$customer->id}", 'local');

        PaymentConfirmation::query()->create([
            'customer_id' => $customer->id,
            'invoice_id' => $invoiceId,
            'amount' => (int) $validated['amount'],
            'bank_name' => trim($validated['bank_name']),
            'sender_name' => trim($validated['sender_name']),
            'proof_path' => $path,
            'note' => isset($validated['note']) ? trim($validated['note']) : null,
            'status' => 'pending',
        ]);

        return back()->with('status', 'Konfirmasi transfer berhasil dikirim. Admin akan memverifikasi dan menerbitkan kwitansi.');
    }

    public function reportIssue(Request $request): RedirectResponse
    {
        $customer = $this->portalCustomer($request);
        if (! $customer) {
            return redirect()->route('portal.login');
        }

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'description.required' => 'Deskripsi gangguan wajib diisi.',
            'description.min' => 'Mohon jelaskan gangguan minimal 5 karakter.',
        ]);

        $ticket = Ticket::query()->create([
            'customer_id' => $customer->id,
            'category' => trim($validated['category']),
            'priority' => TicketPriority::Medium,
            'status' => TicketStatus::Open,
            'description' => trim($validated['description']),
        ]);

        return back()->with('status', "Laporan gangguan berhasil dibuat dengan kode tiket {$ticket->code}.");
    }

    public function requestPackageChange(Request $request): RedirectResponse
    {
        $customer = $this->portalCustomer($request);
        if (! $customer) {
            return redirect()->route('portal.login');
        }

        $validated = $request->validate([
            'requested_package_id' => ['required', 'integer', 'exists:packages,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $targetPkg = Package::query()->where('is_active', true)->find($validated['requested_package_id']);
        if (! $targetPkg) {
            return back()->withErrors(['requested_package_id' => 'Paket yang dipilih tidak tersedia.']);
        }

        if ((int) $targetPkg->id === (int) $customer->package_id) {
            return back()->withErrors(['requested_package_id' => 'Anda sudah menggunakan paket ini.']);
        }

        $hasPending = PackageChangeRequest::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPending) {
            return back()->withErrors(['requested_package_id' => 'Anda masih memiliki pengajuan ganti paket yang menunggu persetujuan.']);
        }

        PackageChangeRequest::query()->create([
            'customer_id' => $customer->id,
            'current_package_id' => $customer->package_id,
            'requested_package_id' => $targetPkg->id,
            'note' => isset($validated['note']) ? trim($validated['note']) : null,
            'status' => 'pending',
        ]);

        return back()->with('status', "Pengajuan ganti ke paket {$targetPkg->name} telah dikirim untuk disetujui admin.");
    }

    public function downloadProof(PaymentConfirmation $confirmation): StreamedResponse
    {
        abort_unless(auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false, 403);
        abort_unless($confirmation->proof_path !== '' && Storage::disk('local')->exists($confirmation->proof_path), 404);

        return Storage::disk('local')->response($confirmation->proof_path, basename($confirmation->proof_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function portalCustomer(Request $request): ?Customer
    {
        $id = $request->session()->get(self::SESSION_KEY);
        if (! $id) {
            return null;
        }

        return Customer::query()->find((int) $id);
    }
}
