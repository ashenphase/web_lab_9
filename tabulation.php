<?php

declare(strict_types=1);

function functionValue(float $x): ?float
{
    if ($x <= 10) {
        return $x ** 2 * ($x - 2) + 4;
    }
    if ($x < 20) {
        return 11 * $x - 55;
    }
    if ($x === 100.0) {
        return null;
    }

    return ($x - 100) / (100 - $x) - $x / 10 + 2;
}

function addRow(array &$rows, float $x, float $lower, float $upper): bool
{
    $value = functionValue($x);
    $rows[] = ['x' => $x, 'value' => $value];

    return $value !== null && ($value < $lower || $value >= $upper);
}

function tabulate(float $start, float $step, int $count, float $lower, float $upper, string $loop): array
{
    $rows = [];
    $stopped = false;
    $i = 0;

    // Считаем x от начального значения, чтобы ошибки дробного шага не накапливались.
    $argument = fn (int $i): float => (float) sprintf('%.15g', $start + $i * $step);

    switch ($loop) {
        case 'while':
            while ($i < $count && !$stopped) {
                $stopped = addRow($rows, $argument($i), $lower, $upper);
                $i++;
            }
            break;
        case 'do-while':
            if ($count > 0) {
                do {
                    $stopped = addRow($rows, $argument($i), $lower, $upper);
                    $i++;
                } while ($i < $count && !$stopped);
            }
            break;
        default:
            for (; $i < $count; $i++) {
                $stopped = addRow($rows, $argument($i), $lower, $upper);
                if ($stopped) {
                    break;
                }
            }
    }

    $values = array_filter(array_column($rows, 'value'), fn ($value) => $value !== null);
    $sum = array_sum($values);
    $statistics = [
        'Минимум' => $values ? min($values) : null,
        'Максимум' => $values ? max($values) : null,
        'Среднее' => $values ? $sum / count($values) : null,
        'Сумма' => $sum,
    ];

    return ['rows' => $rows, 'statistics' => $statistics, 'stopped' => $stopped];
}
