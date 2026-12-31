<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\InstallationLead;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicRegistrationController extends Controller
{
    public function show(): View
    {
        return view('public.register', [
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
            'areas' => Area::query()->orderBy('name')->get(),
            'packages' => Package::query()->where('is_active', true)->orderBy('speed_mbps')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:25'],
            'address' => ['required', 'string', 'max:500'],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'address.required' => 'Alamat pemasangan wajib diisi.',
        ]);

        $authUser = $request->user();
        $isCollector = $authUser && $authUser->hasRole(\App\Enums\UserRole::Collector->value);

        InstallationLead::query()->create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'address' => trim($validated['address']),
            'area_id' => $validated['area_id'] ?? null,
            'package_id' => $validated['package_id'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'registered_by' => $authUser?->id,
            'collector_id' => $isCollector ? $authUser->id : null,
            'status' => 'new',
        ]);

        return back()->with('status', 'Pendaftaran pemasangan berhasil dikirim! Tim kami akan segera menghubungi Anda via WhatsApp untuk survei & jadwal pemasangan.');
    }
}
