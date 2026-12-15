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
     * Se o horário (no fuso de exibição) está dentro de alguma faixa diária. Aceita faixa que passa da meia-noite.
     */
    public function withinDailyWindow(?Carbon $at = null): bool
    {
        if (!$this->hasDailyWindow()) {
            return true;
        }

        $time = ($at ?? now())->copy()->setTimezone(config('app.display_timezone'))->format('H:i');

        foreach ($this->daily_windows as ['start' => $start, 'end' => $end]) {
            if ($start < $end ? $time >= $start && $time < $end : $time >= $start || $time < $end) {
                return true;
            }
        }

        return false;
    }

    public function dailyWindowsLabel(): string
    {
        $labels = array_map(fn ($w) => "{$w['start']} às {$w['end']}", $this->daily_windows ?? []);

        return count($labels) > 1
            ? implode(', ', array_slice($labels, 0, -1)).' e '.end($labels)
            : implode('', $labels);
    }

    public function postbacksPerMinute(): float
    {
        return $this->postback_frequency === 'hour' ? $this->postback_count / 60 : (float) $this->postback_count;
    }

    /**
     * Crédito ao iniciar ou retomar, para o primeiro postback sair já no primeiro minuto mesmo em ritmo por hora.
     */
    public function startingDispatchCredit(): float
    {
        return $this->postbacksPerMinute() < 1 ? 1.0 : 0.0;
    }
}
