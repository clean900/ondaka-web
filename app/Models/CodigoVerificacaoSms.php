<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodigoVerificacaoSms extends Model
{
    use MassPrunable;

    protected $table = 'codigos_verificacao_sms';

    protected $fillable = [
        'user_id', 'codigo_hash', 'telefone', 'proposito',
        'tentativas', 'expira_em', 'usado_em', 'ip_solicitacao',
    ];

    protected $casts = [
        'expira_em' => 'datetime',
        'usado_em' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * O schedule em routes/console.php corre `model:prune` sobre este modelo
     * todos os dias. Sem o trait e sem este metodo o comando nao apagava nada:
     * contava 0, dizia "No prunable records found" e seguia calado -- a tabela
     * crescia sem limite e guardava telefone e IP indefinidamente.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(30));
    }
}
