<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Copy;
use App\Models\Game;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Étiquetage')]
class Labeling extends Component
{
    private const MAX_RESULTS = 12;

    public string $barcodeInput = '';

    public ?string $barcode = null;

    public ?int $existingCopyId = null;

    public bool $changingGame = false;

    public string $search = '';

    public bool $creatingGame = false;

    public string $newTitle = '';

    public ?int $newCategoryId = null;

    public ?string $message = null;

    public string $messageType = 'success';

    public function submitBarcode(): void
    {
        if (filled($this->barcodeInput)) {
            $this->scan($this->barcodeInput);
        }
    }

    public function scan(string $code): void
    {
        $code = Copy::normalizeBarcode($code);

        $this->resetEntry();
        $this->message = null;

        if (! preg_match('/^LUDO-\d{4,6}$/', $code)) {
            $this->flash("Code non reconnu : « {$code} ».", 'error');

            return;
        }

        $this->barcode = $code;
        $this->existingCopyId = Copy::where('barcode', $code)->value('id');

        $this->dispatch($this->existingCopyId ? 'focus-barcode' : 'focus-search');
    }

    public function changeGame(): void
    {
        $this->changingGame = true;
        $this->dispatch('focus-search');
    }

    public function startCreatingGame(): void
    {
        $this->creatingGame = true;
        $this->newTitle = trim($this->search);
        $this->dispatch('focus-new-title');
    }

    public function cancelEntry(): void
    {
        $this->resetEntry();
        $this->dispatch('focus-barcode');
    }

    public function register(int $gameId): void
    {
        if (! $this->barcode) {
            return;
        }

        $game = Game::find($gameId);

        if (! $game) {
            $this->flash('Ce jeu n\'existe plus.', 'error');

            return;
        }

        if ($this->existingCopyId) {
            Copy::whereKey($this->existingCopyId)->update(['game_id' => $game->id]);
            $this->flash("{$this->barcode} : jeu modifié → « {$game->title} »");
        } else {
            try {
                Copy::create(['game_id' => $game->id, 'barcode' => $this->barcode]);
            } catch (UniqueConstraintViolationException) {
                $this->resetEntry();
                $this->flash("{$this->barcode} est déjà enregistré.", 'error');

                return;
            }

            $this->flash("{$this->barcode} → « {$game->title} »");
        }

        $this->resetEntry();
        $this->dispatch('focus-barcode');
    }

    public function createGame(): void
    {
        $this->validate(
            [
                'newTitle' => ['required', 'string', 'max:255'],
                'newCategoryId' => ['nullable', 'exists:categories,id'],
            ],
            attributes: ['newTitle' => 'titre', 'newCategoryId' => 'catégorie'],
        );

        $game = Game::create([
            'title' => trim($this->newTitle),
            'category_id' => $this->newCategoryId,
        ]);

        $this->register($game->id);
    }

    public function removeCopy(int $copyId): void
    {
        $copy = Copy::withCount('loans')->find($copyId);

        if (! $copy) {
            return;
        }

        if (! $this->withRemovable($copy)->removable) {
            $this->flash('Cet exemplaire a des prêts ou a été enregistré il y a plus d\'un jour : passez par l\'administration.', 'error');

            return;
        }

        $copy->delete();

        if ($this->existingCopyId === $copyId) {
            $this->resetEntry();
        }

        $this->flash("{$copy->barcode} : enregistrement annulé.");
        $this->dispatch('focus-barcode');
    }

    #[Computed]
    public function existingCopy(): ?Copy
    {
        return $this->existingCopyId
            ? $this->withRemovable(Copy::with('game.category')->withCount('loans')->find($this->existingCopyId))
            : null;
    }

    /**
     * Accent-, case- and punctuation-insensitive search over the whole catalog,
     * done in PHP so it behaves the same on SQLite and MySQL (SQLite's LIKE
     * doesn't fold accents, so "oeufs" would never match "œufs").
     *
     * @return Collection<int, array{id: int, title: string, category: ?string, copies: int}>
     */
    #[Computed]
    public function results(): Collection
    {
        $words = collect(explode(' ', self::normalize($this->search)))->filter();

        if ($words->isEmpty()) {
            return collect();
        }

        return $this->catalog()
            ->filter(fn (array $game) => $words->every(fn (string $word) => str_contains($game['needle'], $word)))
            ->sort(fn (array $a, array $b) => [! str_starts_with($a['needle'], $words->first()), $a['needle']]
                <=> [! str_starts_with($b['needle'], $words->first()), $b['needle']])
            ->take(self::MAX_RESULTS)
            ->values();
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::orderBy('label')->get(['id', 'label']);
    }

    #[Computed]
    public function recentCopies(): Collection
    {
        return Copy::with('game')->withCount('loans')->latest('id')->limit(8)->get()
            ->each(fn (Copy $copy) => $this->withRemovable($copy));
    }

    #[Computed]
    public function copiesCount(): int
    {
        return Copy::count();
    }

    #[Computed]
    public function gamesWithoutCopyCount(): int
    {
        return Game::doesntHave('copies')->count();
    }

    public function render()
    {
        return view('livewire.labeling');
    }

    /**
     * @return Collection<int, array{id: int, title: string, category: ?string, copies: int, needle: string}>
     */
    private function catalog(): Collection
    {
        return Game::with('category:id,label')
            ->withCount('copies')
            ->get(['id', 'title', 'category_id'])
            ->map(fn (Game $game) => [
                'id' => $game->id,
                'title' => $game->title,
                'category' => $game->category?->label,
                'copies' => $game->copies_count,
                'needle' => self::normalize($game->title),
            ]);
    }

    /**
     * A copy can be undone from this public page only while it's fresh and has
     * never been loaned; anything else goes through the admin.
     */
    private function withRemovable(?Copy $copy): ?Copy
    {
        $copy?->setAttribute(
            'removable',
            $copy->loans_count === 0 && $copy->created_at->greaterThan(now()->subDay()),
        );

        return $copy;
    }

    private static function normalize(string $text): string
    {
        $withoutApostrophes = preg_replace("/['’]/u", '', Str::lower($text));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::ascii($withoutApostrophes)));
    }

    private function resetEntry(): void
    {
        $this->reset([
            'barcodeInput', 'barcode', 'existingCopyId', 'changingGame',
            'search', 'creatingGame', 'newTitle', 'newCategoryId',
        ]);
        $this->resetValidation();
    }

    private function flash(string $text, string $type = 'success'): void
    {
        $this->message = $text;
        $this->messageType = $type;
    }
}
