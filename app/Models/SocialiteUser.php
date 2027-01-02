<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class SocialiteUser extends Model
{
    use MassPrunable;

    protected $fillable = ['user_id', 'provider', 'provider_id', 'name', 'email'];

    /**
     * Identitäten ohne Benutzer: Die Registrierung wurde abgebrochen. Die Datenschutzerklärung
     * sagt die Löschung nach spätestens einer Woche zu.
     *
     * @return Builder<SocialiteUser>
     */
    public function prunable(): Builder
    {
        return static::query()->whereNull('user_id')->where('created_at', '<=', now()->subDay());
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function firstOrCreate($providerUser, $provider)
    {
        $socialiteUser = SocialiteUser::where('provider', $provider)
            ->where('provider_id', $providerUser->getId())
            ->first();

        if ($socialiteUser) {
            return $socialiteUser;
        } else {
            $socialiteUser = SocialiteUser::create([
                'provider' => $provider,
                'provider_id' => $providerUser->getId(),
                'name' => $providerUser->getName(),
                'email' => $providerUser->getEmail(),
            ]);

            return $socialiteUser;
        }
    }
}
