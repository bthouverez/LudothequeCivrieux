<?php

namespace App\Filament\Pages;

use App\Models\Copy;
use App\Models\Family;
use App\Models\Loan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class Scans extends Page
{
    protected string $view = 'filament.pages.scans';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?string $navigationLabel = 'Scans';

    protected static ?string $title = 'Scanner un exemplaire';

    public string $barcode = '';

    public bool $searched = false;

    public ?string $resolvedBarcode = null;

    public ?Copy $copy = null;

    /** @var array<int> */
    public array $cart = [];

    public ?int $selectedFamilyId = null;

    /**
     * Called by the global keyboard listener (see scans.blade.php), so the
     * douchette works no matter which element currently has focus.
     */
    public function scan(string $code): void
    {
        $this->barcode = $code;
        $this->search();
    }

    public function updatedBarcode(): void
    {
        $this->search();
    }

    public function search(): void
    {
        $barcode = trim($this->barcode);

        $this->searched = filled($barcode);
        $this->resolvedBarcode = filled($barcode) ? $this->normalizeBarcode($barcode) : null;

        $this->copy = $this->resolvedBarcode
            ? Copy::query()
                ->with([
                    'game',
                    'loans' => fn ($query) => $query->whereNull('returned_at')->with(['family', 'copies.game']),
                ])
                ->where('barcode', $this->resolvedBarcode)
                ->first()
            : null;
    }

    public function clearSearch(): void
    {
        $this->barcode = '';
        $this->copy = null;
        $this->searched = false;
        $this->resolvedBarcode = null;
    }

    /**
     * Accepts either the 4-digit suffix typed/scanned, or the full
     * "LUDO-XXXX" code as sent by the barcode scanner.
     */
    private function normalizeBarcode(string $barcode): string
    {
        if (preg_match('/^LUDO-\d{4}$/i', $barcode)) {
            return strtoupper($barcode);
        }

        if (preg_match('/^\d{1,4}$/', $barcode)) {
            return 'LUDO-'.str_pad($barcode, 4, '0', STR_PAD_LEFT);
        }

        return $barcode;
    }


    public function isCopyInCart(): bool
    {
        return $this->copy !== null && in_array($this->copy->id, $this->cart, true);
    }

    public function addToCart(): void
    {
        if (! $this->copy->isAvailable()) {
            return;
        }

        if (! $this->isCopyInCart()) {
            $this->cart[] = $this->copy->id;
        }

        Notification::make()
            ->title($this->copy->game?->title.' ajouté au panier')
            ->success()
            ->send();

        $this->clearSearch();
    }

    public function removeFromCart(int $copyId): void
    {
        $this->cart = array_values(array_diff($this->cart, [$copyId]));
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->selectedFamilyId = null;
    }

    /**
     * @return Collection<int, Copy>
     */
    public function cartCopies(): Collection
    {
        if (empty($this->cart)) {
            return collect();
        }

        return Copy::query()
            ->whereIn('id', $this->cart)
            ->with('game')
            ->get()
            ->sortBy(fn (Copy $copy): int => array_search($copy->id, $this->cart))
            ->values();
    }

    /**
     * @return Collection<int, Family>
     */
    public function families(): Collection
    {
        return Family::query()->orderBy('name')->get(['id', 'name', 'nb_children']);
    }

    /**
     * Quota d'emprunt de la famille sélectionnée, pour affichage dans le panier.
     *
     * @return array{family: Family, active: int, quota: int, projected: int}|null
     */
    public function selectedFamilyQuota(): ?array
    {
        if (! $this->selectedFamilyId) {
            return null;
        }

        $family = Family::find($this->selectedFamilyId);

        if (! $family) {
            return null;
        }

        $active = $family->activeCopiesCount();

        return [
            'family' => $family,
            'active' => $active,
            'quota' => $family->loanQuota(),
            'projected' => $active + count($this->cart),
        ];
    }

    public function validateLoan(): void
    {
        if (empty($this->cart) || ! $this->selectedFamilyId) {
            Notification::make()
                ->title('Sélectionnez une famille et au moins un exemplaire avant de valider.')
                ->warning()
                ->send();

            return;
        }

        $family = Family::find($this->selectedFamilyId);
        $quota = $family->loanQuota();
        $projected = $family->activeCopiesCount() + count($this->cart);

        if ($projected > $quota) {
            Notification::make()
                ->title('Quota dépassé')
                ->body("{$family->name} emprunterait {$projected} jeu(x) au total, pour un quota de {$quota} (nb enfants + 1).")
                ->danger()
                ->send();

            return;
        }

        $loan = Loan::create([
            'family_id' => $this->selectedFamilyId,
            'started_at' => now(),
            'limit_at' => now()->addDays(21),
            'extensions' => 0,
        ]);

        $loan->copies()->attach($this->cart);

        Notification::make()
            ->title('Prêt enregistré')
            ->success()
            ->send();

        $this->clearCart();
        $this->clearSearch();
    }

    public function markCurrentLoanAsReturned(): void
    {
        $loan = $this->copy?->loans->first();

        if (! $loan) {
            return;
        }

        $loan->update(['returned_at' => now()]);

        Notification::make()
            ->title('Prêt marqué comme rendu')
            ->success()
            ->send();

        $this->search();
    }



    public function markCurrentLoanAsReturnedAction(): Action
    {
        return Action::make('markCurrentLoanAsReturned')
            ->label('Marquer le prêt comme rendu')
            ->icon('heroicon-o-check')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Marquer ce prêt comme rendu ?')
            ->action(fn() => $this->markCurrentLoanAsReturned());
    }

}
