<?php

namespace App\Filament\Widgets;

use App\Models\Bet;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use stdClass;

class BetsTable extends TableWidget
{
    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $until = null;

    #[Url]
    public ?string $result = null;

    #[Url]
    public ?string $tags = null;

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function table(Table $table): Table
    {
        $bets = Bet::query();

        if ($this->from && $this->until) {
            $bets->whereDate('created_at', '>=', $this->from)
                ->whereDate('created_at', '<=', $this->until);
        }

        if ($this->result && $this->result != 'Todos') {
            $bets->where('result', $this->result);
        }

        $tags = explode(',', $this->tags);
        
        $bets->where(function ($query) use ($tags) {
            foreach ($tags as $tag) {
                $unicode = substr(json_encode($tag), 1, -1);
                
                $query->whereJsonContains('tags', $tag)
                    ->orWhereJsonContains('tags', $unicode)
                    ->orWhereLike('tags', '%' . $tag . '%')
                    ->orWhereLike('tags', '%' . $unicode . '%');
            }
        });

        return $table
            ->query(fn (): Builder => $bets)
            ->heading('Apuestas')
            ->columns([
                TextColumn::make('#')->state(
                    static function (HasTable $livewire, stdClass $rowLoop): string {
                        return (string) (
                            $rowLoop->iteration + ($livewire->getTableRecordsPerPage() * ($livewire->getTablePage() - 1))
                        );
                    }
                ),

                TextColumn::make('created_at')
                    ->label('Fecha y hora')
                    ->datetime('d/m/Y h:i A')
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Descripción')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => nl2br(e($state)))
                    ->html(),

                TextColumn::make('amount')
                    ->label('Apostado')
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => number_format($state, 2)),

                TextColumn::make('odds')
                    ->label('Cuota')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => number_format($state, 2))
                    ->sortable(),

                TextColumn::make('revenue')
                    ->label('Ganancia')
                    ->getStateUsing(function ($record) {
                        if ($record->result == 'Ganado') {
                            return number_format($record->amount * $record->odds, 2);
                        }

                        return '-';
                    }),

                BadgeColumn::make('result')
                    ->label('Resultado')
                    ->colors([
                        'success' => 'Ganado',
                        'danger' => 'Perdido',
                        'primary' => 'Abierto',
                    ]),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Editar')
                    ->button()
                    ->icon('heroicon-o-pencil-square')
                    ->modalWidth(Width::Large)
                    ->modalSubmitAction(function (Action $action) {
                        return $action
                            ->label('Guardar cambios')
                            ->icon('heroicon-o-check-circle');
                    })
                    ->modalCancelAction(function (Action $action) {
                        return $action
                            ->label('Cancelar')
                            ->icon('heroicon-o-x-circle');
                    })
                    ->fillForm(fn ($record): array => [
                        'description' => $record->description,
                        'amount' => $record->amount,
                        'odds' => $record->odds,
                        'result' => $record->result,
                        'tags' => $record->tags,
                    ])
                    ->form([
                        Textarea::make('description')
                            ->label('Descripción')
                            ->rows(4)
                            ->required(),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('amount')
                                    ->label('Monto')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->required(),

                                TextInput::make('odds')
                                    ->label('Cuota')
                                    ->numeric()
                                    ->minValue(1.01)
                                    ->required(),
                            ]),

                        TagsInput::make('tags')
                            ->label('Etiquetas')
                            ->required(),

                        Grid::make(2)
                            ->schema([
                                Select::make('result')
                                    ->label('Resultado')
                                    ->options([
                                        'Abierto' => 'Abierto',
                                        'Ganado' => 'Ganado',
                                        'Perdido' => 'Perdido',
                                    ]),
                            ]),
                    ])
                    ->action(function ($record, array $data): void {
                        $record->update($data);

                        Notification::make()
                            ->title('Apuesta editada exitosamente')
                            ->success()
                            ->send();

                        redirect('/');
                    }),

                Action::make('delete')
                    ->label('Eliminar')
                    ->button()
                    ->color('danger')
                    ->icon('heroicon-o-trash')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->delete();

                        Notification::make()
                            ->title('Apuesta eliminada exitosamente')
                            ->success()
                            ->send();

                        redirect('/');
                    }),
            ])
            ->defaultSort('id', 'desc');
    }
}
