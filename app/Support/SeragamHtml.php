<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

class SeragamHtml
{
    public static function badge(string $text, string $variant = 'secondary'): string
    {
        return '<span class="badge badge-'.e($variant).'">'.e($text).'</span>';
    }

    public static function statusBadge(string $value): string
    {
        $variant = match ($value) {
            'Selesai', 'PG' => 'success',
            'Pending', 'TK' => 'warning',
            'Gagal' => 'danger',
            'Retur', 'SD' => 'info',
            default => 'secondary',
        };

        return self::badge($value, $variant);
    }

    public static function stockPill(int|string|null $stok, ?string $label = null): string
    {
        $qty = (int) ($stok ?? 0);
        $variant = $qty <= 0 ? 'danger' : ($qty <= 5 ? 'warning' : 'success');
        $text = $label !== null ? "{$label}: {$qty}" : (string) $qty;

        return self::badge($text, $variant);
    }

    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp '.number_format((int) round($amount ?? 0), 0, ',', '.');
    }

    public static function actionLink(
        string $url,
        string $label,
        string $iconClass,
        string $hoverClass = 'hover:bg-orange-50 hover:text-orange-600'
    ): string {
        return '<a href="'.e($url).'" class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 '.e($hoverClass).' transition-colors">'
            .'<i class="'.e($iconClass).'" style="width: 14px;"></i>'
            .'<span>'.e($label).'</span>'
            .'</a>';
    }

    /**
     * Tombol aksi dropdown untuk memicu modal cetak barcode dengan pilihan jumlah salinan.
     */
    public static function barcodeActionButton(
        string $baseUrl,
        string $title,
        ?string $skuId = null,
        ?string $barangId = null,
        int $stok = 0,
        string $label = 'Cetak Label Barcode'
    ): string {
        $attrs = 'type="button" '
            .'class="js-barcode-print-trigger w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition-colors border-0 bg-transparent text-left" '
            .'style="cursor: pointer;" '
            .'data-barcode-url="'.e($baseUrl).'" '
            .'data-barcode-title="'.e($title).'" '
            .'data-barcode-stok="'.max(0, $stok).'"';

        if ($skuId !== null && $skuId !== '') {
            $attrs .= ' data-barang-ukuran-id="'.e($skuId).'"';
        }
        if ($barangId !== null && $barangId !== '') {
            $attrs .= ' data-barang-id="'.e($barangId).'"';
        }

        return '<button '.$attrs.'>'
            .'<i class="fa fa-barcode text-slate-600" style="width: 14px;"></i>'
            .'<span>'.e($label).'</span>'
            .'</button>';
    }

    /**
     * @param  array<int, string>  $itemsHtml
     */
    public static function actionDropdown(array $itemsHtml): string
    {
        $filtered = array_values(array_filter($itemsHtml, static fn (string $item): bool => trim($item) !== ''));
        if ($filtered === []) {
            return '<span class="text-muted">-</span>';
        }

        return '<div class="inline-block text-left">'
            .'<button type="button" class="btn btn-sm btn-secondary shadow-sm action-dropdown-btn" '
            .'style="border-radius: 8px; width: 32px; height: 32px; padding: 0;" title="Aksi" aria-expanded="false">'
            .'<i class="fa fa-ellipsis-v"></i>'
            .'</button>'
            .'<div class="action-dropdown-menu hidden fixed z-50 w-44 rounded-xl bg-white p-1.5 shadow-xl border border-slate-200 text-left">'
            .implode('', $filtered)
            .'</div>'
            .'</div>';
    }

    /**
     * @param  array<int, string>  $extraLinks
     */
    public static function resourceActions(
        Model $model,
        ?string $showRoute = null,
        ?string $editRoute = null,
        ?string $destroyRoute = null,
        array $extraLinks = []
    ): string {
        $user = auth()->user();
        $items = [];

        if ($showRoute !== null && $user?->can('view', $model)) {
            $items[] = self::actionLink($showRoute, 'Detail Data', 'fa fa-eye text-sky-500', 'hover:bg-sky-50 hover:text-sky-600');
        }

        if ($editRoute !== null && $user?->can('update', $model)) {
            $items[] = self::actionLink($editRoute, 'Edit Data', 'fa fa-edit text-orange-500', 'hover:bg-orange-50 hover:text-orange-600');
        }

        foreach ($extraLinks as $extra) {
            if (trim($extra) !== '') {
                $items[] = $extra;
            }
        }

        if ($destroyRoute !== null && $user?->can('delete', $model)) {
            $items[] = '<form action="'.e($destroyRoute).'" method="POST" class="delete-form">'
                .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                .'<input type="hidden" name="_method" value="DELETE">'
                .'<button type="button" class="delete-button w-full flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors border-0 bg-transparent text-left" style="cursor: pointer;">'
                .'<i class="fa fa-trash text-rose-500" style="width: 14px;"></i>'
                .'<span>Hapus Data</span>'
                .'</button>'
                .'</form>';
        }

        return self::actionDropdown($items);
    }
}
