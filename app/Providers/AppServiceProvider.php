<?php

declare(strict_types=1);

namespace App\Providers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Infolists\Components\Entry;
use Filament\Support\Components\Component;
use Filament\Support\Concerns\Configurable;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureTable();
        $this->translatableComponents();
        $this->configurePasswords();
        $this->configureRateLimiting();
        $this->configureActions();
        if (! app()->environment('production') && config('mail.redirect_to')) {
            Mail::alwaysTo(config('mail.redirect_to'));
        }
    }

    /**
     * Local fallback passwords: at least 12 characters everywhere, full strength in production.
     */
    private function configurePasswords(): void
    {
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)->letters()->mixedCase()->numbers()->symbols()->max(255)->uncompromised()
            : Password::min(12)->max(255));
    }

    /**
     * Only the failed logins count: the workers of a depot share the same IP address.
     */
    private function configureRateLimiting(): void
    {
        $failed = fn (Response $response): bool => $response->getStatusCode() === Response::HTTP_UNPROCESSABLE_ENTITY;

        RateLimiter::for('password-login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('username')).'|'.$request->ip())->after($failed),
            Limit::perMinute(30)->by($request->ip())->after($failed),
        ]);
    }

    private function translatableComponents(): void
    {
        foreach ([Field::class, BaseFilter::class, Column::class, Entry::class] as $component) {
            /* @var Configurable $component */
            $component::configureUsing(function (Component $translatable): void {
                /** @phpstan-ignore method.notFound */
                $translatable->translateLabel();
            });
        }
    }

    private function configureActions(): void
    {
        CreateAction::configureUsing(function (CreateAction $action): void {
            $action->label('Ajouter')
                ->modalSubmitActionLabel('Ajouter')
                ->createAnotherAction(fn (Action $action): Action => $action->label('Ajouter et ajouter un autre'))
                ->icon(Heroicon::Plus);
        });
        EditAction::configureUsing(function (EditAction $action): void {
            $action->icon(Heroicon::Pencil);
        });
        DeleteAction::configureUsing(function (DeleteAction $action): void {
            $action->icon(Heroicon::Trash);
        });
        ViewAction::configureUsing(function (ViewAction $action): void {
            $action->icon(Heroicon::Eye);
        });
    }

    private function configureTable(): void
    {
        Table::configureUsing(function (Table $table): void {
            $table->striped()
                ->deferLoading();
        });
    }

    private function configureRichEditor(): void
    {
        RichEditor::configureUsing(function (RichEditor $richEditor): void {
            $richEditor->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'textColor', 'link', 'h2', 'h3'],
                ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
                ['table', 'grid'],
                ['clearFormatting', 'undo', 'redo'],
            ]);
        });
    }
}
