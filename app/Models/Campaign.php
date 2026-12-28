<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Campaign extends Model
{
    public const WAITING = 'Aguardando';
    public const SCHEDULED = 'Agendado';
    public const SENDING = 'Enviando';
    public const PAUSED = 'Pausado';
    public const ENDED = 'Encerrado';
    public const FINISHED = 'Finalizado';

    // Mínimo de envios no primeiro minuto ao iniciar ou retomar, para o primeiro postback sair logo
    public const STARTING_CREDIT = 1;

    protected $fillable = [
        'name', 'totalLeads', 'isProcessing', 'sendState', 'status', 'sendedLeads', 'processedLeadsCount',
        'webhook_url', 'postback_frequency', 'postback_count', 'starts_at', 'ends_at', 'dispatch_credit',
        'daily_windows',
    ];

    protected $casts = [
        'isProcessing' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'dispatch_credit' => 'float',
        'daily_windows' => 'array',
    ];


    use HasFactory;

    public function leads()
    {

        return $this->hasMany(Lead::class);
    }

    public function isActive(): bool
    {
        return in_array($this->sendState, [self::SCHEDULED, self::SENDING]);
    }

    public function hasDailyWindow(): bool
    {
        return !empty($this->daily_windows);
    }

    /**
     * Faixa diária que vale no horário (no fuso de exibição). Aceita faixa que passa da meia-noite.
     */
    public function dailyWindowAt(?Carbon $at = null): ?array
    {
        $time = ($at ?? now())->copy()->setTimezone(config('app.display_timezone'))->format('H:i');

        foreach ($this->daily_windows ?? [] as $window) {
            ['start' => $start, 'end' => $end] = $window;
            if ($start < $end ? $time >= $start && $time < $end : $time >= $start || $time < $end) {
                return $window;
            }
        }

        return null;
    }

    public function withinDailyWindow(?Carbon $at = null): bool
    {
        return !$this->hasDailyWindow() || $this->dailyWindowAt($at) !== null;
    }

    /**
     * Quantidade e unidade do ritmo. Faixa sem ritmo próprio usa o da campanha.
     */
    public function rate(?array $window = null): array
    {
        return isset($window['count'])
            ? [(int) $window['count'], $window['frequency']]
            : [(int) $this->postback_count, $this->postback_frequency];
    }

    public function rateLabel(?array $window = null): string
    {
        [$count, $frequency] = $this->rate($window);

        return "{$count} por ".($frequency === 'hour' ? 'hora' : 'minuto');
    }

    public function postbacksPerMinute(?Carbon $at = null): float
    {
        [$count, $frequency] = $this->rate($this->dailyWindowAt($at));

        return $frequency === 'hour' ? $count / 60 : (float) $count;
    }
}
