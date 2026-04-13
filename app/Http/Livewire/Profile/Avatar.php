<?php

namespace App\Http\Livewire\Profile;

use Filament\Facades\Filament;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

class Avatar extends Component
{
    use WithFileUploads;

    public $user;
    public $picture;

    protected $listeners = [
        'doDeleteProfilePicture'
    ];

    public function render()
    {
        return view('livewire.profile.avatar');
    }

    public function updatedPicture(): void
    {
        $validator = Validator::make([
            'picture' => $this->picture,
        ], [
            'picture' => 'required|image|mimes:jpg,png,jpeg,webp|max:10240'
        ]);
        
        if ($validator->fails()) {
            Notification::make()
                ->title('Validation Error')
                ->body($validator->messages()->first('picture'))
                ->danger()
                ->send();
            return;
        }

        try {
            \Log::info('=== AVATAR UPLOAD DEBUG START ===');

            // Delete old picture if exists
            if ($this->user->picture && Storage::disk('public')->exists($this->user->picture)) {
                \Log::info('Deleting old picture: ' . $this->user->picture);
                Storage::disk('public')->delete($this->user->picture);
            }

            // Generate unique filename
            $filename = 'profile-' . $this->user->id . '-' . time() . '.' . $this->picture->getClientOriginalExtension();
            
            // Store the file
            $path = $this->picture->storeAs('profile_pictures', $filename, 'public');
            
            \Log::info('Stored path: ' . $path);
            
            // Test if file is accessible via URL
            $testUrl = asset('storage/' . $path);
            \Log::info('Test URL: ' . $testUrl);
            
            // Update user with the correct path
            $this->user->update([
                'picture' => $path
            ]);

            // Refresh user data
            $this->user->refresh();

            \Log::info('Final picture path: ' . $this->user->picture);
            \Log::info('Final picture URL: ' . $this->user->picture_url);
            \Log::info('=== AVATAR UPLOAD DEBUG END ===');

            Notification::make()
                ->title('Success')
                ->body('Profile picture updated successfully!')
                ->success()
                ->send();

            // FIXED: Use dispatch instead of return redirect in void function
            $this->dispatch('avatar-updated');

        } catch (\Exception $e) {
            \Log::error('Avatar upload error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            // Notification::make()
            //     ->title('Error')
            //     ->body('Failed to upload profile picture. Please try again.')
            //     ->danger()
            //     ->send();
        }
    }

    public function deleteProfilePicture(): void
    {
        Notification::make()
            ->warning()
            ->title('Delete confirmation')
            ->body('Are you sure you want to delete your profile picture?')
            ->actions([
                Action::make('confirm')
                    ->label('Confirm')
                    ->color('danger')
                    ->button()
                    ->close()
                    ->emit('doDeleteProfilePicture'),

                Action::make('cancel')
                    ->label('Cancel')
                    ->close()
            ])
            ->persistent()
            ->send();
    }

    public function doDeleteProfilePicture(): void
    {
        try {
            if ($this->user->picture && Storage::disk('public')->exists($this->user->picture)) {
                Storage::disk('public')->delete($this->user->picture);
            }

            $this->user->update([
                'picture' => null
            ]);

            Notification::make()
                ->title('Success')
                ->body('Profile picture removed successfully!')
                ->success()
                ->send();

            // FIXED: Use dispatch instead of return redirect in void function
            $this->dispatch('avatar-updated');

        } catch (\Exception $e) {
            \Log::error('Avatar delete error: ' . $e->getMessage());
            
            Notification::make()
                ->title('Error')
                ->body('Failed to remove profile picture. Please try again.')
                ->danger()
                ->send();
        }
    }
}