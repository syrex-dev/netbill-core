<?php

namespace App\Filament\Pages\Auth;

use App\Enums\UserRole;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class EditProfile extends BaseEditProfile
{
    public function getView(): string
    {
        return 'filament.pages.auth.edit-profile';
    }

    public function getTitle(): string|Htmlable
    {
        return 'Profil Saya';
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Profil & Keamanan Akun';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun')
                    ->description('Perbarui nama, email login, dan nomor WhatsApp aktif Anda.')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        $this->getNameFormComponent()
                            ->label('Nama Lengkap')
                            ->columnSpan(['default' => 1, 'md' => 2]),
                        $this->getEmailFormComponent()
                            ->label('Alamat Email'),
                        TextInput::make('phone')
                            ->label('Nomor WhatsApp')
                            ->tel()
                            ->maxLength(25)
                            ->placeholder('081234567890'),
                    ]),

                Section::make('Keamanan & Kata Sandi')
                    ->description('Kosongkan jika tidak ingin mengganti kata sandi Anda saat ini.')
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        $this->getPasswordFormComponent()
                            ->label('Kata Sandi Baru'),
                        $this->getPasswordConfirmationFormComponent()
                            ->label('Ulangi Kata Sandi Baru'),
                        $this->getCurrentPasswordFormComponent()
                            ->label('Kata Sandi Saat Ini')
                            ->columnSpan(['default' => 1, 'md' => 2]),
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = $this->getUser();
        $roleName = (string) ($user->roles->first()?->name ?? '');
        $roleLabel = UserRole::tryFrom($roleName)?->label() ?? ($roleName !== '' ? ucfirst($roleName) : 'Pengguna');
        $initials = collect(explode(' ', trim((string) $user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'TC';

        return [
            'profileUser' => $user,
            'initials' => $initials,
            'roleLabel' => $roleLabel,
            'isOwner' => $user->hasRole(UserRole::Owner->value),
            'permissionCount' => $user->getAllPermissions()->count(),
            'assignedAreas' => $user->assignedAreas()->orderBy('areas.name')->pluck('areas.name')->implode(', '),
            'joinedAt' => $user->created_at?->translatedFormat('d M Y') ?? '-',
        ];
    }
}
