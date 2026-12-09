<?php

if (! function_exists('rupiah')) {
    /** 28000 -> "Rp28.000" */
    function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('short_rupiah')) {
    /** Compact amount for chart labels: 1250000 -> "1,3 jt", 85000 -> "85 rb". */
    function short_rupiah(int|float|null $amount): string
    {
        $amount = (float) $amount;

        return match (true) {
            $amount >= 1_000_000 => rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' jt',
            $amount >= 1_000 => number_format($amount / 1_000, 0, ',', '.').' rb',
            default => number_format($amount, 0, ',', '.'),
        };
    }
}

if (! function_exists('provinces')) {
    /** The 38 provinces of Indonesia, as stored on stores and products. */
    function provinces(): array
    {
        return [
            'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan',
            'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 'DKI Jakarta', 'Banten', 'Jawa Barat', 'Jawa Tengah',
            'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Kalimantan Barat',
            'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 'Sulawesi Utara',
            'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku',
            'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Tengah', 'Papua Pegunungan', 'Papua Selatan',
        ];
    }
}

if (! function_exists('status_tone')) {
    /** Badge colour for an order or store status. */
    function status_tone(string $status): string
    {
        return match ($status) {
            'completed', 'approved', 'active' => 'good',
            'paid', 'processing', 'shipped', 'pending' => 'info',
            'unpaid', 'hidden' => 'warn',
            'cancelled', 'rejected', 'suspended', 'removed' => 'bad',
            default => 'neutral',
        };
    }
}
