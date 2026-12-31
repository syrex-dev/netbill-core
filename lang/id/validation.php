<?php

return [
    'required' => ':attribute wajib diisi.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'unique' => ':attribute sudah digunakan.',
    'min' => [
        'numeric' => ':attribute minimal bernilai :min.',
        'string' => ':attribute minimal berisi :min karakter.',
    ],
    'max' => [
        'numeric' => ':attribute maksimal bernilai :max.',
        'string' => ':attribute maksimal berisi :max karakter.',
    ],
    'integer' => ':attribute harus berupa bilangan bulat.',
    'between' => [
        'numeric' => ':attribute harus bernilai antara :min dan :max.',
    ],
    'exists' => ':attribute yang dipilih tidak valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'phone' => 'nomor WhatsApp',
        'password' => 'kata sandi',
        'address' => 'alamat',
        'area_id' => 'wilayah',
        'package_id' => 'paket',
        'pppoe_username' => 'username PPPoE',
        'pppoe_profile' => 'profil PPPoE',
        'due_day' => 'tanggal jatuh tempo',
        'speed_mbps' => 'kecepatan (Mbps)',
        'price' => 'harga',
        'status' => 'status',
    ],
];
