<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Le formulaire de la lettre d'info, en bas de l'accueil.
 */
final class NewsletterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'in:inscription,desinscription'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Indiquez votre adresse e-mail.',
            'email.email' => 'Cette adresse e-mail ne semble pas complète : vérifiez-la (par exemple : vous@exemple.be).',
            'email.max' => 'Cette adresse e-mail est trop longue.',
        ];
    }

    public function isSubscribing(): bool
    {
        return $this->validated('action') === 'inscription';
    }

    public function email(): string
    {
        return mb_strtolower(mb_trim($this->validated('email')));
    }

    /**
     * En cas d'erreur, retour au formulaire lui-même, en bas de la page, et non en haut de l'accueil.
     */
    protected function getRedirectUrl(): string
    {
        return route('home').'#lettre';
    }
}
