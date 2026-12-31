<?php

namespace App\Filament\Resources;

use App\Enums\MessageType;
use App\Filament\Resources\MessageTemplateResource\Pages;
use App\Models\MessageTemplate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MessageTemplateResource extends Resource
{
    protected static ?string $model = MessageTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?string $modelLabel = 'Template Pesan';

    protected static ?string $pluralModelLabel = 'Template Pesan';

    protected static ?string $navigationLabel = 'Template Pesan';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Template WhatsApp')
                ->columns(2)
                ->components([
                    Select::make('type')
                        ->label('Jenis Pesan')
                        ->options(MessageType::options())
                        ->disabledOn('edit')
                        ->required(),
                    TextInput::make('name')
                        ->label('Nama Template')
                        ->required()
                        ->maxLength(100),
                    Toggle::make('is_active')
                        ->label('Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('body')
                        ->label('Isi Pesan')
                        ->required()
                        ->rows(7)
                        ->helperText('Variabel yang tersedia: {nama}, {periode}, {total}, {jatuh_tempo}, {link_tagihan}')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama Template')->searchable()->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (MessageType $state): string => $state->label()),
                TextColumn::make('body')->label('Pratinjau Isi')->limit(60),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMessageTemplates::route('/'),
            'edit' => Pages\EditMessageTemplate::route('/{record}/edit'),
        ];
    }
}
