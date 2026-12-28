<?php

namespace Olz\Common\Components\OlzGraph;

use Olz\Common\Components\OlzComponent;
use Olz\Common\Components\OlzEmbedInterface;
use Olz\Entity\Measurement;

/**
 * @phpstan-type Series array{
 *   label: string,
 *   measurements: string[],
 *   color?: string,
 * }
 * @phpstan-type Args array{
 *   title?: string,
 *   description?: string,
 *   series: list<Series>,
 * }
 *
 * @extends OlzComponent<Args>
 *
 * @implements OlzEmbedInterface<Args>
 */
class OlzGraph extends OlzComponent implements OlzEmbedInterface {
    public function getHtml(mixed $args): string {
        $series = $args['series'];
        if (isset($args['title']) || isset($args['description'])) {
            return $this->renderChart(
                $args['title'] ?? '',
                $args['description'] ?? '',
                $series,
            );
        }
        return "<div class='olz-graph'>"
            .$this->renderChartSvg($series, 'Statistik')
            ."</div>";
    }

    /**
     * @param list<Series> $series
     */
    public function renderChart(string $title, string $description, array $series): string {
        $svg = $this->renderChartSvg($series, $title);
        return "<div class='content-full'>"
            ."<h2>{$title}</h2>"
            ."<p>{$description}</p>"
            ."<div style='overflow-x: auto;'>".$svg."</div>"
            ."</div>";
    }

    /**
     * @param list<Series> $series
     */
    public function renderChartSvg(array $series, string $title = ''): string {
        $default_colors = [
            '#006600',
            '#0033aa',
            '#880000',
            '#66aa00',
            '#0077cc',
            '#bb5500',
            '#eeee00',
            '#00bbee',
            '#eeaa00',
        ];
        $current_year = intval($this->dateUtils()->getCurrentDateInFormat('Y'));
        $current_month = intval($this->dateUtils()->getCurrentDateInFormat('m'));
        $min_year = $current_year - 19;
        $measurement_repo = $this->entityManager()->getRepository(Measurement::class);

        // 0 = January of $min_year; the chart covers the last 20 years up to the current month.
        $end_index = ($current_year - $min_year) * 12 + ($current_month - 1);

        // series index => [month index => value], split by the granularity stored in the data.
        /** @var array<int, array<int, float>> $monthly_values */
        $monthly_values = [];
        /** @var array<int, array<int, float>> $yearly_values */
        $yearly_values = [];
        foreach ($series as $i => $entry) {
            $measurements = $measurement_repo->findBy(
                ['name' => $entry['measurements']],
                ['year' => 'ASC', 'month' => 'ASC'],
            );
            foreach ($measurements as $measurement) {
                $year = $measurement->getYear();
                $month = $measurement->getMonth();
                $value = $measurement->getValue();
                if ($value === null) {
                    continue;
                }
                // `month === 0` means a yearly value; `month` 1-12 is a monthly value.
                if ($month === 0) {
                    $index = $year === $current_year ? $end_index : ($year - $min_year) * 12 + 12;
                    $is_yearly = true;
                } else {
                    $index = ($year - $min_year) * 12 + ($month - 1);
                    $is_yearly = false;
                }
                if ($index < 0 || $index > $end_index) {
                    continue;
                }
                if ($is_yearly) {
                    $yearly_values[$i][$index] = ($yearly_values[$i][$index] ?? 0.0) + $value;
                } else {
                    $monthly_values[$i][$index] = ($monthly_values[$i][$index] ?? 0.0) + $value;
                }
            }
        }
        $px_per_month = 3;
        $height = 320;
        $pad_left = 60;
        $pad_right = 220;
        $pad_top = 20;
        $pad_bottom = 40;
        $plot_height = $height - $pad_top - $pad_bottom;
        $plot_width = max(1, $end_index) * $px_per_month;
        $width = $pad_left + $plot_width + $pad_right;
        $max_value = 1;
        foreach ([$monthly_values, $yearly_values] as $values_by_series) {
            foreach ($values_by_series as $by_index) {
                foreach ($by_index as $value) {
                    if ($value > $max_value) {
                        $max_value = $value;
                    }
                }
            }
        }
        $step = max(1, intval(ceil($max_value / 4)));
        $max_y = $step * 4;

        $x_of = fn (int $index): float => $pad_left + $index * $px_per_month;
        $y_of = fn (float $value): float => $pad_top + (1 - $value / $max_y) * $plot_height;

        $svg = "<svg class='olz-verein-statistik' width='{$width}' height='{$height}' viewBox='0 0 {$width} {$height}' xmlns='http://www.w3.org/2000/svg' role='img' aria-label='{$title}'>";

        // Horizontal grid lines and Y labels.
        for ($i = 0; $i <= 4; $i++) {
            $y = round($pad_top + (1 - $i / 4) * $plot_height, 1);
            $tick_value = $step * $i;
            $svg .= "<line x1='{$pad_left}' y1='{$y}' x2='".($pad_left + $plot_width)."' y2='{$y}' stroke='#dddddd' stroke-width='1' />";
            $svg .= "<text x='".($pad_left - 8)."' y='".($y + 4)."' text-anchor='end' font-size='11' fill='#666666'>{$tick_value}</text>";
        }

        // Vertical grid lines and X labels at the start (January) of each year.
        for ($year = $min_year; $year <= $current_year; $year++) {
            $index = ($year - $min_year) * 12;
            if ($index > $end_index) {
                continue;
            }
            $x = round($x_of($index), 1);
            $svg .= "<line x1='{$x}' y1='{$pad_top}' x2='{$x}' y2='".($pad_top + $plot_height)."' stroke='#dddddd' stroke-width='1' />";
            $svg .= "<text x='{$x}' y='".($pad_top + $plot_height + 18)."' text-anchor='left' font-size='10' fill='#666666'>{$year}</text>";
        }

        // Axes.
        $svg .= "<line x1='{$pad_left}' y1='{$pad_top}' x2='{$pad_left}' y2='".($pad_top + $plot_height)."' stroke='#999999' stroke-width='1' />";
        $svg .= "<line x1='{$pad_left}' y1='".($pad_top + $plot_height)."' x2='".($pad_left + $plot_width)."' y2='".($pad_top + $plot_height)."' stroke='#999999' stroke-width='1' />";

        // Series lines, points and legend.
        $legend_x = $pad_left + $plot_width + 20;
        $legend_y = $pad_top + 10;
        foreach ($series as $i => $entry) {
            $color = $entry['color'] ?? $default_colors[$i % count($default_colors)];
            $label = $entry['label'];
            $series_values = [
                'month' => $monthly_values[$i] ?? [],
                'year' => $yearly_values[$i] ?? [],
            ];
            foreach ($series_values as $scale => $by_index) {
                $points = '';
                foreach ($by_index as $index => $value) {
                    $x = round($x_of($index), 1);
                    $y = round($y_of($value), 1);
                    $points .= "{$x},{$y} ";
                }
                if ($points === '') {
                    continue;
                }
                $dash_attr = $scale === 'year' ? " stroke-dasharray='4 4'" : '';
                $svg .= "<polyline points='".trim($points)."' fill='none' stroke='{$color}' stroke-width='2'{$dash_attr} />";
            }
            $svg .= "<rect x='{$legend_x}' y='{$legend_y}' width='14' height='14' fill='{$color}' />";
            $svg .= "<text x='".($legend_x + 20)."' y='".($legend_y + 12)."' font-size='12' fill='#333333'>{$label}</text>";
            $legend_y += 22;
        }

        $svg .= "</svg>";

        return $svg;
    }

    /** @return Args */
    public function parseEmbed(string $args): array {
        $series = $this->parseSeries($args);
        if (count($series) === 0) {
            throw new \InvalidArgumentException('GRAPH benötigt mindestens eine Messreihe');
        }
        return ['series' => $series];
    }

    /** @return list<Series> */
    protected function parseSeries(string $args): array {
        $series = [];
        foreach (explode(',', $args) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            $label = $entry;
            $measurements = [$entry];
            if (str_contains($entry, '=')) {
                [$label, $measurements_part] = explode('=', $entry, 2);
                $label = trim($label);
                $measurements = array_map('trim', explode('+', $measurements_part));
            }
            $series[] = ['label' => $label, 'measurements' => $measurements];
        }
        return $series;
    }
}
