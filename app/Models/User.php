<?php

namespace App\Models;

use App\Core\RoleConstants;
use Devaslanphp\FilamentAvatar\Core\HasAvatarUrl;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail, CanResetPassword, FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable, HasAvatarUrl;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'fname',      // Add this
        'mname',      // Add this  
        'lname',      // Add this
        'email',
        'password',
        'bio',
        'is_email_visible',
        'picture',
        'total_points',
        'status',
        'student_id',
        'student_id_picture'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'picture_url',
        'has_profile_picture'
    ];

    public static function boot()
    {
        parent::boot();

        static::created(function (User $item) {
            UserRole::create([
                'role_id' => Role::where('name', RoleConstants::MEMBER->value)->first()->id,
                'user_id' => $item->id
            ]);
        });

        // Delete user data when user is deleted
        static::deleting(function (User $user) {
            // Delete profile picture from storage
            if ($user->picture && Storage::disk('public')->exists($user->picture)) {
                Storage::disk('public')->delete($user->picture);
            }

            // Delete student ID picture from storage if exists
            if ($user->student_id_picture && Storage::disk('public')->exists($user->student_id_picture)) {
                Storage::disk('public')->delete($user->student_id_picture);
            }

            // Remove user roles (from user_roles table)
            $user->roles()->detach();
            
            // Delete user notifications
            $user->appNotifications()->detach();
            
            // Delete all user content
            $user->discussions()->delete();
            $user->replies()->delete();
            $user->comments()->delete();
            $user->likes()->delete();
            
            // Delete social accounts
            $user->socials()->delete();
            
            // Delete followers/following
            $user->followings()->detach();
            
            // Delete discussion visits
            $user->discussionVisits()->delete();
        });

        // Clean up files when picture is updated
        static::updating(function (User $user) {
            $originalPicture = $user->getOriginal('picture');
            $newPicture = $user->picture;

            // Delete old picture if it's being changed and the file exists
            if ($originalPicture && $originalPicture !== $newPicture && Storage::disk('public')->exists($originalPicture)) {
                Storage::disk('public')->delete($originalPicture);
            }

            $originalStudentIdPicture = $user->getOriginal('student_id_picture');
            $newStudentIdPicture = $user->student_id_picture;

            // Delete old student ID picture if it's being changed
            if ($originalStudentIdPicture && $originalStudentIdPicture !== $newStudentIdPicture && Storage::disk('public')->exists($originalStudentIdPicture)) {
                Storage::disk('public')->delete($originalStudentIdPicture);
            }
        });
    }

    /**
     * Get the full URL for the profile picture.
     */
    public function getPictureUrlAttribute(): ?string
    {
        if (!$this->picture) {
            return null;
        }

        // Check if it's already a full URL (from social login, etc.)
        if (filter_var($this->picture, FILTER_VALIDATE_URL)) {
            return $this->picture;
        }

        // For local files, use the asset helper with the storage path
        // Remove any duplicate 'profile_pictures' from the path
        $path = $this->picture;
        if (str_contains($path, 'profile_pictures/profile_pictures')) {
            $path = str_replace('profile_pictures/profile_pictures', 'profile_pictures', $path);
        }
        
        return asset('storage/' . $path);
    }

    /**
     * Check if user has a custom profile picture.
     */
    public function getHasProfilePictureAttribute(): bool
    {
        return !empty($this->picture);
    }

    /**
     * Get the path to the profile picture in storage.
     */
    public function getPicturePathAttribute(): ?string
    {
        if (!$this->picture) {
            return null;
        }

        // Return full storage path for local files
        if (!filter_var($this->picture, FILTER_VALIDATE_URL)) {
            return Storage::disk('public')->path($this->picture);
        }

        return null;
    }

    /**
     * Delete the current profile picture from storage.
     */
    public function deleteProfilePicture(): bool
    {
        if ($this->picture && Storage::disk('public')->exists($this->picture)) {
            $deleted = Storage::disk('public')->delete($this->picture);
            if ($deleted) {
                $this->update(['picture' => null]);
                return true;
            }
        }
        return false;
    }

    /**
     * Get the URL for the student ID picture.
     */
    public function getStudentIdPictureUrlAttribute(): ?string
    {
        if (!$this->student_id_picture) {
            return null;
        }

        return Storage::disk('public')->url($this->student_id_picture);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
    }

    public function canAccessFilament(): bool
    {
        return $this->has(RoleConstants::ADMIN->value);
    }

    public function has(string $role): bool
    {
        return $this->roles()->where('name', $role)->count() != 0;
    }

    public function can($abilities, $arguments = []): bool
    {
        $permissions = [];
        if (!is_iterable($abilities)) {
            $permissions = [$abilities];
        } else {
            foreach ($abilities as $ability) {
                $permissions[] = $ability;
            }
        }
        return $this->roles->pluck('permissions')->flatten()->whereIn('name', $permissions)->count();
    }

    public function appNotifications(): BelongsToMany
    {
        return $this->belongsToMany(Notification::class, 'user_notifications', 'user_id', 'notification_id')->withPivot(['via_web', 'via_email']);
    }

    public function socials(): HasMany
    {
        return $this->hasMany(Social::class, 'user_id', 'id');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class, 'user_id', 'id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class, 'user_id', 'id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id', 'id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class, 'user_id', 'id');
    }

    public function followings(): BelongsToMany
    {
        return $this->belongsToMany(Discussion::class, 'followers', 'user_id', 'discussion_id')->withPivot('type');
    }

    public function discussionVisits(): HasMany
    {
        return $this->hasMany(DiscussionVisit::class, 'user_id', 'id');
    }

    public function discussionsTotalViews(): Attribute
    {
        return new Attribute(
            get: fn() => $this->discussions()->sum('visits')
        );
    }

    public function discussionsTotalUniqueViews(): Attribute
    {
        return new Attribute(
            get: fn() => $this->discussions()->sum('unique_visits')
        );
    }

    public function lastActivity(): Attribute
    {
        return new Attribute(
            get: fn() => $this->discussions
                    ->merge($this->replies)
                    ->merge($this->comments)
                    ->merge($this->likes)
                    ->sortByDesc('updated_at')
                    ->first()?->updated_at ?? $this->updated_at
        );
    }

    public function hasNotification(string $notification, bool $isWeb, bool $isMail): bool
    {
        $query = $this->appNotifications()->where('name', $notification);
        if ($isWeb) {
            $query->where('via_web', true);
        }
        if ($isMail) {
            $query->where('via_email', true);
        }
        return $query->count() > 0;
    }

    /**
     * Check if user is approved.
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if user is pending approval.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if user is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Override the default avatar URL to use our custom picture if available.
     * This integrates with the FilamentAvatar package.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        // Use custom profile picture if available
        if ($this->picture_url) {
            // Test if the URL is accessible
            $headers = @get_headers($this->picture_url);
            if ($headers && strpos($headers[0], '200')) {
                return $this->picture_url;
            }
        }

        // Fall back to the default avatar from the package
        return $this->getGravatarUrl() ?? $this->getDefaultAvatarUrl();
    }

    /**
     * Get Gravatar URL (from HasAvatarUrl trait)
     */
    protected function getGravatarUrl(): ?string
    {
        if (!method_exists($this, 'getGravatarUrl')) {
            return null;
        }
        
        return parent::getGravatarUrl();
    }

    /**
     * Get default avatar URL (from HasAvatarUrl trait)
     */
    protected function getDefaultAvatarUrl(): ?string
    {
        if (!method_exists($this, 'getDefaultAvatarUrl')) {
            return null;
        }
        
        return parent::getDefaultAvatarUrl();
    }
}