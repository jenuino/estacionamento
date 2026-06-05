<?php
/**
 * Cálculo de tempo e valor da cobrança por minutagem.
 *
 * Todos os parâmetros vêm da tarifa (tabela "tariffs"), configurável pelo admin:
 *  - price_per_minute  : valor cobrado por minuto
 *  - first_minutes_free: minutos de tolerância gratuitos
 *  - minimum_minutes   : cobrança mínima de tempo (em minutos)
 *  - minimum_charge    : valor mínimo a cobrar (quando houver tempo cobrável)
 *  - max_daily_charge  : teto de valor por período de 24h (0 = sem teto)
 *  - rounding          : 'minute' arredonda para cima por minuto;
 *                        'hour'   arredonda para cima por hora cheia
 */

function compute_charge(string $entryAt, string $exitAt, array $tariff): array
{
    $entry = new DateTime($entryAt);
    $exit  = new DateTime($exitAt);

    $seconds = max(0, $exit->getTimestamp() - $entry->getTimestamp());
    $realMinutes = (int) ceil($seconds / 60);

    $rounding = $tariff['rounding'] ?? 'minute';
    if ($rounding === 'hour') {
        $billedMinutes = (int) (ceil($realMinutes / 60) * 60);
    } else {
        $billedMinutes = $realMinutes;
    }

    $free = (int) ($tariff['first_minutes_free'] ?? 0);
    $chargeable = max(0, $billedMinutes - $free);

    $minMinutes = (int) ($tariff['minimum_minutes'] ?? 0);
    if ($chargeable > 0 && $minMinutes > 0) {
        $chargeable = max($chargeable, $minMinutes);
    }

    $pricePerMinute = (float) ($tariff['price_per_minute'] ?? 0);
    $amount = $chargeable * $pricePerMinute;

    $minCharge = (float) ($tariff['minimum_charge'] ?? 0);
    if ($amount > 0 && $minCharge > 0) {
        $amount = max($amount, $minCharge);
    }

    $maxDaily = (float) ($tariff['max_daily_charge'] ?? 0);
    if ($maxDaily > 0) {
        $days = max(1, (int) ceil($billedMinutes / 1440));
        $amount = min($amount, $maxDaily * $days);
    }

    $amount = round($amount, 2);

    return [
        'real_minutes'   => $realMinutes,
        'billed_minutes' => $billedMinutes,
        'chargeable'     => $chargeable,
        'amount'         => $amount,
    ];
}

/** Formata uma duração em minutos como "Xh Ymin". */
function format_duration(int $minutes): string
{
    if ($minutes <= 0) {
        return '0 min';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h > 0 && $m > 0) {
        return "{$h}h {$m}min";
    }
    if ($h > 0) {
        return "{$h}h";
    }
    return "{$m} min";
}

/** Busca uma tarifa pelo id. */
function get_tariff(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM tariffs WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/** Lista de tarifas (ativas por padrão). */
function list_tariffs(bool $onlyActive = false): array
{
    $sql = 'SELECT * FROM tariffs';
    if ($onlyActive) {
        $sql .= ' WHERE active = 1';
    }
    $sql .= ' ORDER BY is_default DESC, name ASC';
    return db()->query($sql)->fetchAll();
}
