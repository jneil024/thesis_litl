<?php

namespace App\Filament\Resources;

use App\Core\PermissionConstants;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table;
use Filament\Tables;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-user';
    protected static ?string $navigationGroup = 'Users & Permissions';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Display Name')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Grid::make(4)
                    ->schema([
                        Forms\Components\TextInput::make('fname')
                            ->label('First Name')
                            ->maxLength(100)
                            ->nullable()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('mname')
                            ->label('Middle Name')
                            ->maxLength(100)
                            ->nullable()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('lname')
                            ->label('Last Name')
                            ->maxLength(100)
                            ->nullable()
                            ->columnSpan(1),

                            Forms\Components\Select::make('suffix')
                            ->label('Suffix')
                            ->options([
                                'Jr.' => 'Jr.',
                                'Sr.' => 'Sr.',
                                'II' => 'II',
                                'III' => 'III',
                                'IV' => 'IV',
                                'V' => 'V',
                                'PhD' => 'PhD',
                                'MD' => 'MD',
                                'MIT' => 'MIT',
                                'Engr.' => 'Engr.',
                            ])
                            ->searchable()
                            ->nullable()
                            ->placeholder('Select suffix')
                            ->columnSpan(1),
                    ]),

                Forms\Components\TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('student_id')
                    ->label('Student ID')
                    ->maxLength(255)
                    ->nullable(),

                Forms\Components\FileUpload::make('student_id_picture')
                    ->label('Student ID Picture')
                    ->image()
                    ->directory('student-id-pictures')
                    ->maxSize(2048)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/jpg'])
                    ->getUploadedFileNameForStorageUsing(
                        fn (TemporaryUploadedFile $file): string => (string) str($file->getClientOriginalName())
                            ->prepend('student-id-'),
                    )
                    ->nullable()
                    ->helperText('Upload a clear picture of student ID card (max: 2MB)')
                    ->imagePreviewHeight(150),

                Forms\Components\Select::make('roles')
                    ->multiple()
                    ->required()
                    ->preload()
                    ->relationship('roles', 'name')
                    ->afterStateUpdated(function ($state, $record) {
                        // Prevent removing admin role from users who have it
                        if ($record && $record->has('admin')) {
                            $currentRoles = collect($state);
                            if (!$currentRoles->contains('admin')) {
                                // Re-add admin role if it was removed
                                $state = $currentRoles->push('admin')->unique()->toArray();
                            }
                        }
                    }),

                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ])
                    ->required()
                    ->default('pending')
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Display Name')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('realname')
                    ->label('Full Name')
                    ->getStateUsing(function (User $record) {
                        $nameParts = [];
                        
                        if ($record->fname) {
                            $nameParts[] = $record->fname;
                        }
                        
                        if ($record->mname) {
                            $nameParts[] = $record->mname;
                        }
                        
                        if ($record->lname) {
                            $nameParts[] = $record->lname;
                        }
                        
                        if ($record->suffix) {
                            $nameParts[] = $record->suffix;
                        }
                        
                        if (empty($nameParts)) {
                            return '-';
                        }
                        
                        return implode(' ', $nameParts);
                    })
                    ->searchable(['fname', 'mname', 'lname', 'suffix'])
                    ->sortable(query: function ($query, string $direction) {
                        $query->orderBy('lname', $direction)
                              ->orderBy('fname', $direction)
                              ->orderBy('mname', $direction)
                              ->orderBy('suffix', $direction);
                    }),
    
                Tables\Columns\TextColumn::make('email')
                    ->label('Email address')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('student_id')
                    ->label('Student ID')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\ImageColumn::make('student_id_picture')
                ->label('ID Picture')
                ->disk('public')
                ->size(40)
                ->extraImgAttributes(['class' => 'rounded cursor-pointer'])
                ->action(
                    Tables\Actions\Action::make('viewImage')
                        ->modalHeading('Student ID Picture')
                        ->modalContent(function (User $record) {
                            return view('filament.components.image-modal', [
                                'imagePath' => $record->student_id_picture
                            ]);
                        })
                        ->modalWidth('lg')
                ),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('email_verified_at')
                    ->label('Account verified at')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TagsColumn::make('roles.name')
                    ->label('Roles')
                    ->limit(3)
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),

                Tables\Filters\Filter::make('has_student_id')
                    ->label('Has Student ID')
                    ->query(fn ($query) => $query->whereNotNull('student_id')),
                    
                Tables\Filters\Filter::make('has_suffix')
                    ->label('Has Suffix')
                    ->query(fn ($query) => $query->whereNotNull('suffix')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('approve')
                    ->action(fn (User $record) => $record->update(['status' => 'approved']))
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn (User $record) => $record->status === 'pending'),

                Tables\Actions\Action::make('reject')
                    ->action(fn (User $record) => $record->update(['status' => 'rejected']))
                    ->requiresConfirmation()
                    ->color('danger')
                    ->icon('heroicon-o-x')
                    ->visible(fn (User $record) => $record->status === 'pending'),

                // Delete action with admin protection
                Tables\Actions\DeleteAction::make()
                    ->hidden(fn (User $record): bool => $record->has('admin'))
                    ->requiresConfirmation()
                    ->modalHeading('Delete User')
                    ->modalSubheading(fn (User $record): string => "Are you sure you want to delete {$record->name}? This action cannot be undone.")
                    ->action(function (User $record): void {
                        if ($record->has('admin')) {
                            \Filament\Notifications\Notification::make()
                                ->title('Cannot Delete Admin User')
                                ->body('Admin users cannot be deleted for security reasons.')
                                ->danger()
                                ->send();
                            return;
                        }
                        $record->delete();
                    }),
            ])
            ->bulkActions([
                // Bulk delete with admin protection
                Tables\Actions\DeleteBulkAction::make()
                    ->action(function ($records): void {
                        $nonAdminRecords = $records->filter(fn (User $record) => !$record->has('admin'));
                        $adminRecords = $records->filter(fn (User $record) => $record->has('admin'));
                        
                        if ($adminRecords->isNotEmpty()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Cannot Delete Admin Users')
                                ->body($adminRecords->count() . ' admin user(s) were not deleted for security reasons.')
                                ->warning()
                                ->send();
                        }
                        
                        if ($nonAdminRecords->isNotEmpty()) {
                            $nonAdminRecords->each->delete();
                            
                            \Filament\Notifications\Notification::make()
                                ->title('Users Deleted')
                                ->body($nonAdminRecords->count() . ' user(s) have been deleted successfully.')
                                ->success()
                                ->send();
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Delete Selected Users')
                    ->modalSubheading('Are you sure you want to delete these users? This action cannot be undone.'),

                Tables\Actions\BulkAction::make('approve')
                    ->action(fn ($records) => $records->each->update(['status' => 'approved']))
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check'),

                Tables\Actions\BulkAction::make('reject')
                    ->action(fn ($records) => $records->each->update(['status' => 'rejected']))
                    ->requiresConfirmation()
                    ->color('danger')
                    ->icon('heroicon-o-x'),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}