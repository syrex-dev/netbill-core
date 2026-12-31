<?php

use App\Support\PhoneNormalizer;

test('normalizes indonesian mobile numbers to 62 prefix', function (string $input, string $expected) {
    expect(PhoneNormalizer::normalize($input))->toBe($expected);
})->with([
    ['081234567890', '6281234567890'],
    ['+62 812-3456-7890', '6281234567890'],
    ['6281234567890', '6281234567890'],
    ['006281234567890', '6281234567890'],
    ['81234567890', '6281234567890'],
    ['  0812 3456 7890  ', '6281234567890'],
    ['', ''],
]);

test('validates indonesian mobile format', function () {
    expect(PhoneNormalizer::isValidIndonesianMobile('081234567890'))->toBeTrue()
        ->and(PhoneNormalizer::isValidIndonesianMobile('+628123456789'))->toBeTrue()
        ->and(PhoneNormalizer::isValidIndonesianMobile('12345'))->toBeFalse();
});
