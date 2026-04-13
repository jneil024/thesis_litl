<?php

namespace App\Http\Livewire\Layout\Dialogs;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Auth\Events\Registered;
use Livewire\Component;
use Phpsa\FilamentPasswordReveal\Password;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Filament\Notifications\Notification;

class Register extends Component implements HasForms
{
    use InteractsWithForms;
    use WithRateLimiting;
    use WithFileUploads;

    public $student_id_picture;

    public function mount()
    {
        $this->form->fill();
    }

    public function render()
    {
        return view('livewire.layout.dialogs.register');
    }

    protected function getFormSchema(): array
    {
        return [
            // 2-Column Grid Layout
            \Filament\Forms\Components\Grid::make(2)
                ->schema([
                    // Left Column - Account Information
                    \Filament\Forms\Components\Section::make('Account Information')
                        ->schema([
                            TextInput::make('name')
                                ->label('Display Name')
                                ->required()
                                ->maxLength(255)
                                ->helperText('Your username for the platform')
                                ->columnSpanFull(),

                            \Filament\Forms\Components\Grid::make(2)
                                ->schema([
                                    Password::make('password')
                                        ->label('Password')
                                        ->confirmed()
                                        ->required()
                                        ->columnSpan(1),

                                    Password::make('password_confirmation')
                                        ->label('Confirm Password')
                                        ->required()
                                        ->columnSpan(1),
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columns(1)
                        ->collapsible(false)
                        ->columnSpan(1)
                        ->extraAttributes(['class' => 'bg-slate-50 dark:bg-slate-800/50 rounded-lg p-4']),

                    // Right Column - Personal Information
                    \Filament\Forms\Components\Section::make('Personal Information')
                        ->schema([
                            TextInput::make('email')
                                ->label('Email Address')
                                ->email()
                                ->unique(table: User::class, column: 'email')
                                ->required()
                                ->columnSpanFull(),

                            \Filament\Forms\Components\Grid::make(4)
                                ->schema([
                                    TextInput::make('fname')
                                        ->label('First Name')
                                        ->required()
                                        ->maxLength(100)
                                        ->rule('regex:/^[a-zA-Z\s\-\'\."]+$/')
                                        ->validationAttribute('first name')
                                        ->columnSpan(1),

                                    TextInput::make('mname')
                                        ->label('Middle')
                                        ->maxLength(100)
                                        ->rule('regex:/^[a-zA-Z\s\-\'\."]*$/')
                                        ->validationAttribute('middle name')
                                        ->nullable()
                                        ->columnSpan(1),

                                    TextInput::make('lname')
                                        ->label('Last Name')
                                        ->required()
                                        ->maxLength(100)
                                        ->rule('regex:/^[a-zA-Z\s\-\'\."]+$/')
                                        ->validationAttribute('last name')
                                        ->columnSpan(1),

                                    Select::make('suffix')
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
                                            'DDS' => 'DDS',
                                            'Esq.' => 'Esq.',
                                        ])
                                        ->searchable()
                                        ->nullable()
                                        ->placeholder('Select suffix')
                                        ->columnSpan(1),
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columns(1)
                        ->collapsible(false)
                        ->columnSpan(1)
                        ->extraAttributes(['class' => 'bg-slate-50 dark:bg-slate-800/50 rounded-lg p-4']),
                ]),

            // Student Information Section (Full Width) - REQUIRED
            \Filament\Forms\Components\Section::make('Student Information')
                ->schema([
                    \Filament\Forms\Components\Grid::make(2)
                        ->schema([
                            TextInput::make('student_id')
                                ->label('Student ID')
                                ->required()
                                ->maxLength(255)
                                ->helperText('Your student identification number')
                                ->columnSpan(1),

                                FileUpload::make('student_id_picture')
    ->label('Student ID Card')
    ->image()
    ->directory('student-id-pictures')
    ->maxSize(2048)
    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/jpg'])
    ->required()
    ->helperText('Click to upload student ID photo (max: 2MB)')
    ->imagePreviewHeight(150)
    ->visibility('public')
    ->preserveFilenames()
    ->columnSpan(1)
    ->panelLayout('integrated')
    ->extraAttributes([
        'class' => 'border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-blue-500 transition-colors cursor-pointer'
    ])
                        ]),
                ])
                ->collapsible(false)
                ->extraAttributes(['class' => 'bg-slate-50 dark:bg-slate-800/50 rounded-lg p-4']),

            // Terms Agreement
            // \Filament\Forms\Components\Checkbox::make('terms')
            //     ->label('I agree to the terms and conditions')
            //     ->required()
            //     ->validationAttribute('terms agreement')
            //     ->columnSpanFull()
            //     ->extraAttributes(['class' => 'text-sm']),
        ];
    }

    public function register(): void
    {
        try {
            $data = $this->form->getState();
            
            // Handle file upload
            $studentIdPicturePath = null;
            if (isset($data['student_id_picture']) && $data['student_id_picture']) {
                $studentIdPicturePath = $data['student_id_picture'];
            }

            $user = User::create([
                'name' => $data['name'],
                'fname' => $data['fname'],
                'mname' => $data['mname'],
                'lname' => $data['lname'],
                'suffix' => $data['suffix'] ?? null,
                'email' => $data['email'],
                'password' => bcrypt($data['password']),
                'student_id' => $data['student_id'] ?? null,
                'student_id_picture' => $studentIdPicturePath,
                'status' => 'pending',
            ]);
            
            event(new Registered($user));
            
            auth()->login($user);
            
            // Show success notification
            Notification::make()
                ->title('Registration Successful!')
                ->body('Your account has been created. Please check your email for verification.')
                ->success()
                ->send();
            
            session()->flash('registered', $user->id);
            session()->flash('pending_approval', true);
            $this->redirect(route('verification.notice'));

        } catch (\Exception $e) {
            Notification::make()
                ->title('Registration Failed')
                ->body('There was an error creating your account. Please try again.')
                ->danger()
                ->send();
                
            \Log::error('Registration error: ' . $e->getMessage());
        }
    }
}