<?php

declare(strict_types=1);

require dirname(__DIR__) . '/tabulation.php';

function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function queryValue(string $name, string $fallback): string
{
    $value = $_GET[$name] ?? $fallback;
    return is_string($value) ? trim($value) : '';
}

function outputNumber(?float $value): string
{
    return $value === null ? '—' : number_format($value, 3, '.', '');
}

function rowValue(array $row): string
{
    return $row['value'] === null ? 'error' : outputNumber($row['value']);
}

function rowText(array $row): string
{
    return 'f(' . $row['x'] . ')=' . rowValue($row);
}

$start = -2.0;
$step = 2.0;
$count = 13;
$lower = -100.0;
$upper = 1000.0;
$layout = 'D';
$loop = 'for';

$layouts = [
    'A' => 'Простой текст',
    'B' => 'Маркированный список',
    'C' => 'Нумерованный список',
    'D' => 'Таблица',
    'E' => 'Блоки',
];
$loops = ['for' => 'for', 'while' => 'while', 'do-while' => 'do…while'];
$fields = [
    'start' => ['Начальное x', $start],
    'step' => ['Шаг Δx', $step],
    'count' => ['Количество значений', $count],
    'lower' => ['Нижняя граница f(x)', $lower],
    'upper' => ['Верхняя граница f(x)', $upper],
];
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ЛР № 9, вариант 9 — Клим Владислав Игоревич, 251-361</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <div class="container header-content">
            <img class="logo" src="polytech-logo.jpg" alt="Московский Политех">
            <div>
                <strong>Клим Владислав Игоревич</strong><br>
                Группа 251-361<br>
                ЛР № 9, вариант 9
            </div>
        </div>
    </header>

    <main class="container">
        <?php
        $selectedLayout = queryValue('layout', $layout);
        $selectedLoop = queryValue('loop', $loop);
        $layout = isset($layouts[$selectedLayout]) ? $selectedLayout : $layout;
        $loop = isset($loops[$selectedLoop]) ? $selectedLoop : $loop;

        $inputs = [];
        foreach ($fields as $name => [$label, $default]) {
            $inputs[$name] = queryValue($name, (string) $default);
        }
        $count = filter_var($inputs['count'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 10000],
        ]);
        $errors = [];
        foreach ($fields as $name => [$label]) {
            if ($name === 'count') {
                continue;
            }

            $input = $inputs[$name];
            if (!is_numeric($input) || abs((float) $input) > 1e9) {
                $errors[] = 'Поле «' . $label . '» должно содержать число от −10⁹ до 10⁹.';
            }
        }
        if ($count === false) {
            $errors[] = 'Количество значений должно быть целым числом от 1 до 10 000.';
        }
        if ($errors === []) {
            $start = (float) $inputs['start'];
            $step = (float) $inputs['step'];
            $lower = (float) $inputs['lower'];
            $upper = (float) $inputs['upper'];

            if ($step === 0.0) {
                $errors[] = 'Шаг Δx должен отличаться от нуля.';
            }
            if ($lower >= $upper) {
                $errors[] = 'Нижняя граница должна быть меньше верхней.';
            }
        }
        $result = $errors === [] ? tabulate($start, $step, $count, $lower, $upper, $loop) : null;
        ?>

        <h1>Табулирование функции</h1>
        <section class="panel">
            <h2>Параметры</h2>
            <form method="get">
                <?php foreach ($fields as $name => [$label]): ?>
                    <label><?= h($label) ?>
                        <input type="number" name="<?= $name ?>"
                            <?= $name === 'count' ? 'min="1" max="10000"' : 'step="any"' ?>
                            value="<?= h(is_finite((float) $inputs[$name]) && is_numeric($inputs[$name])
                                ? (string) (float) $inputs[$name] : '') ?>" required>
                    </label>
                <?php endforeach; ?>
                <label>Формат вывода
                    <select name="layout">
                        <?php foreach ($layouts as $code => $name): ?>
                            <option value="<?= $code ?>"<?= $code === $layout ? ' selected' : '' ?>><?= $code ?> — <?= h($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Тип цикла
                    <select name="loop">
                        <?php foreach ($loops as $code => $name): ?>
                            <option value="<?= $code ?>"<?= $code === $loop ? ' selected' : '' ?>><?= h($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit">Рассчитать</button>
            </form>
        </section>

        <section class="panel">
            <h2>Формула варианта 9</h2>
            <ul>
                <li>x² · (x − 2) + 4 при x ≤ 10</li>
                <li>11x − 55 при 10 &lt; x &lt; 20</li>
                <li>(x − 100) / (100 − x) − x/10 + 2 при x ≥ 20</li>
            </ul>
        </section>

        <?php if ($result === null): ?>
            <section class="panel">
                <h2>Проверьте параметры</h2>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php else: ?>
            <section class="panel">
                <h2>Результаты</h2>
                <?php if ($result['stopped']): ?>
                    <p>Последнее значение вышло за границы расчёта.</p>
                <?php endif; ?>
                <?php
                $rows = $result['rows'];
                switch ($layout) {
                    case 'A':
                        echo implode("<br>\n", array_map('rowText', $rows));
                        break;
                    case 'B':
                    case 'C':
                        $tag = $layout === 'B' ? 'ul' : 'ol';
                        echo "<$tag>";
                        foreach ($rows as $row) {
                            echo '<li>' . rowText($row) . '</li>';
                        }
                        echo "</$tag>";
                        break;
                    case 'D':
                        echo '<table><thead><tr><th scope="col">№</th><th scope="col">Аргумент x</th><th scope="col">Значение f(x)</th></tr></thead><tbody>';
                        foreach ($rows as $index => $row) {
                            echo '<tr><td>' . ($index + 1) . '</td><td>' . $row['x'] . '</td><td>' . rowValue($row) . '</td></tr>';
                        }
                        echo '</tbody></table>';
                        break;
                    case 'E':
                        echo '<div class="output-blocks">';
                        foreach ($rows as $row) {
                            echo '<div>' . rowText($row) . '</div>';
                        }
                        echo '</div>';
                        break;
                }
                ?>
                <h3>Статистика</h3>
                <ul>
                    <?php foreach ($result['statistics'] as $name => $value): ?>
                        <li><?= $name ?> — <?= outputNumber($value) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </main>

    <footer>Формат вывода — <?= $layouts[$layout] ?></footer>
</body>
</html>
