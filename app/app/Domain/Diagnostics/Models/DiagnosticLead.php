<?php

namespace App\Domain\Diagnostics\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $email
 * @property Carbon $consented_at
 * @property string $consent_version
 * @property string $consent_text
 * @property array<string, mixed> $diagnostic
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['email', 'consented_at', 'consent_version', 'consent_text', 'diagnostic'])]
class DiagnosticLead extends Model
{
    /**
     * Versão do texto de consentimento. Mudou o texto? Mude a versão.
     */
    public const string CONSENT_VERSION = '2026-12-11';

    public const string CONSENT_TEXT = 'Aceito que o RH na Mão guarde meu e-mail e este diagnóstico para entrar em contato sobre a escala 5x2 e o lançamento do produto. Posso pedir a exclusão a qualquer momento.';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'diagnostic' => 'array',
        ];
    }
}
