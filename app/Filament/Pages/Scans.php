<?php

namespace App\Filament\Pages;

use App\Models\Copy;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Scans extends Page
{
    protected string $view = 'filament.pages.scans';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?string $navigationLabel = 'Scans';

    protected static ?string $title = 'Scanner un exemplaire';

    public string $barcode = '';

    public bool $searched = false;

    public ?Copy $copy = null;

    public function updatedBarcode(): void
    {
        $this->search();
    }

    public function search(): void
    {
        $barcode = trim($this->barcode);

        $this->searched = filled($barcode);

        $this->copy = filled($barcode)
            ? Copy::query()
                ->with([
                    'game',
                    'loans' => fn ($query) => $query->whereNull('returned_at')->with('family'),
                ])
                ->where('barcode', $barcode)
                ->first()
            : null;
    }

    public function clearSearch(): void
    {
        $this->barcode = '';
        $this->copy = null;
        $this->searched = false;
    }
}
