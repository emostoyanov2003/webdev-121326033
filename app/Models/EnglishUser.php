<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class EnglishUser extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $table = 'english_users';
    protected $fillable = [
        'name',
        'surname',
        'last_name',
        'email',
        'phone',
        'password',
        'role',
        'terms_accepted_at',
        'google_subject',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_subject',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'terms_accepted_at' => 'datetime',
        ];
    }
    public function children()
    {
        return $this->hasMany(EnglishChild::class, 'user_id');
    }

    public function kindergartens()
    {
        return $this->belongsToMany(
            EnglishKindergartens::class,
            'english_kindergarten_teacher',
            'teacher_id',
            'kindergarten_id'
        )->withTimestamps();
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\EnglishResetPassword($token));
    }

}
