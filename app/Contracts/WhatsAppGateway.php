<?php

namespace App\Contracts;

interface WhatsAppGateway
{
    /**
     * Ambil status sesi WhatsApp saat ini.
     *
     * @return array{connected: bool, status: string, phone: ?string, name: ?string, error: ?string}
     */
    public function getStatus(): array;

    /**
     * Ambil QR code dalam format data URI base64 (untuk ditampilkan di halaman koneksi).
     */
    public function getQrCodeDataUri(): ?string;

    /**
     * Mulai atau sambungkan ulang sesi WhatsApp.
     *
     * @return array{success: bool, message: string}
     */
    public function connect(): array;

    /**
     * Putuskan sesi WhatsApp (logout).
     *
     * @return array{success: bool, message: string}
     */
    public function disconnect(): array;

    /**
     * Kirim pesan teks ke nomor format 628xxxxxxxxx.
     *
     * @return array{success: bool, gateway_id: ?string, error: ?string}
     */
    public function sendText(string $phone, string $body): array;
}
