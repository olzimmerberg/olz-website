<?php

namespace Olz\Common\Utils;

use Olz\Entity\Roles\Role;
use Olz\Roles\Components\OlzRoleInfoModal\OlzRoleInfoModal;
use Olz\Users\Components\OlzUserInfoModal\OlzUserInfoModal;

class EmbedUtils {
    use WithUtilsTrait;

    public const TOKEN_REGEX = '/\{\{\s*([A-Z][A-Z0-9_]*)\s*(?::\s*([^}\r\n]*?)\s*)?\}\}/';

    /**
     * Replaces named text excerpts (`{{KEY:args}}`) in already-rendered HTML.
     */
    public function replaceInHtml(string $html): string {
        return preg_replace_callback(
            self::TOKEN_REGEX,
            fn (array $matches): string => $this->render($matches[1], $matches[2] ?? ''),
            $html,
        ) ?? $html;
    }

    public function render(string $key, string $args = ''): string {
        switch ($key) {
            case 'GRAPH':
                return $this->renderGraph($args);
            case 'RESSORT':
                return $this->renderRessort($args);
            case 'PHOTOS':
                return $this->renderPhotos($args);
            case 'TODO':
                return $this->renderTodo($args);
            default:
                $this->log()->warning("Embed: Unknown embed key: {$key}");
                return $this->renderError("Unbekannter Embed: {$key}");
        }
    }

    protected function renderGraph(string $args): string {
        $series = $this->parseSeries($args);
        if (count($series) === 0) {
            return $this->renderError('GRAPH benötigt mindestens eine Messreihe');
        }
        $svg = $this->statisticsUtils()->renderChartSvg($series, 'Statistik');
        return "<div class='olz-embed olz-embed-graph'>{$svg}</div>";
    }

    /** @return list<array{label: string, names: list<string>}> */
    protected function parseSeries(string $args): array {
        $series = [];
        foreach (explode(',', $args) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            $label = $entry;
            $names = [$entry];
            if (str_contains($entry, '=')) {
                [$label, $names_part] = explode('=', $entry, 2);
                $label = trim($label);
                $names = array_map('trim', explode('+', $names_part));
            }
            $series[] = [
                'label' => $label,
                'names' => $names,
            ];
        }
        return $series;
    }

    protected function renderRessort(string $username): string {
        $username = trim($username);
        if ($username === '') {
            return $this->renderError('RESSORT benötigt einen Ressort-Namen');
        }
        $role_repo = $this->entityManager()->getRepository(Role::class);
        $role = $role_repo->findOneBy(['username' => $username, 'deleted_at' => null]);
        if (!$role) {
            $role = $role_repo->findOneBy(['old_username' => $username, 'deleted_at' => null]);
        }
        if (!$role) {
            $this->log()->warning("Embed: Ressort not found: {$username}");
            return $this->renderError("Ressort nicht gefunden: {$username}");
        }
        $assignees_html = '';
        foreach ([...$role->getUsers()] as $assignee) {
            $assignees_html .= "<div class='assignee'>";
            $assignees_html .= OlzUserInfoModal::render([
                'user' => $assignee,
                'mode' => 'name_picture',
            ]);
            $assignees_html .= "</div>";
        }
        if ($assignees_html === '') {
            $assignees_html = "<p><i>Keine Ressort-Verantwortlichen</i></p>";
        } else {
            $assignees_html = "<div class='role-assignees'>{$assignees_html}</div>";
        }
        $role_html = OlzRoleInfoModal::render(['role' => $role]);
        return "<div class='olz-embed olz-embed-ressort'><h3>{$role_html}</h3>{$assignees_html}</div>";
    }

    protected function renderPhotos(string $key): string {
        $key = trim($key);
        $collection = $this->getPhotoCollection($key);
        if ($collection === null) {
            $this->log()->warning("Embed: Unknown photo collection: {$key}");
            return $this->renderError("Unbekannte Foto-Sammlung: {$key}");
        }
        $images = $collection['images'];
        $columns = $collection['columns'];
        $rows = '';
        for ($offset = 0; $offset < count($images); $offset += $columns) {
            $cells = '';
            for ($i = 0; $i < $columns; $i++) {
                $image = $images[$offset + $i] ?? '';
                $tile = $image !== ''
                    ? $this->imageUtils()->getStaticImageTile($collection['dir'], $image)
                    : '';
                $cells .= "<td>{$tile}</td>";
            }
            $rows .= "<tr>{$cells}</tr>";
        }
        return "<div class='olz-embed olz-embed-photos'><table class='pics grid-{$columns}'>{$rows}</table></div>";
    }

    /** @return ?array{dir: string, columns: int, images: list<string>} */
    protected function getPhotoCollection(string $key): ?array {
        $collections = [
            'training' => [
                'dir' => 'img/fuer_einsteiger',
                'columns' => 4,
                'images' => [
                    'trainings_001', 'trainings_002', 'trainings_003', 'trainings_004',
                    'trainings_005', 'trainings_006', 'trainings_007', 'trainings_008',
                    'trainings_009', 'trainings_010', 'trainings_011', 'trainings_012',
                    'trainings_013', 'trainings_014', 'trainings_015', 'trainings_016',
                ],
            ],
            'ol' => [
                'dir' => 'img/fuer_einsteiger',
                'columns' => 4,
                'images' => [
                    'orientierungslauf_001', 'orientierungslauf_002',
                    'orientierungslauf_003', 'orientierungslauf_004',
                ],
            ],
            'verein' => [
                'dir' => 'img/fuer_einsteiger',
                'columns' => 4,
                'images' => [
                    'ol_zimmerberg_001', 'ol_zimmerberg_002', 'ol_zimmerberg_003', 'ol_zimmerberg_004',
                    'ol_zimmerberg_005', 'ol_zimmerberg_006', 'ol_zimmerberg_007', 'ol_zimmerberg_008',
                    'ol_zimmerberg_009', 'ol_zimmerberg_010', 'ol_zimmerberg_011', 'ol_zimmerberg_012',
                    'ol_zimmerberg_013', 'ol_zimmerberg_014', 'ol_zimmerberg_015', 'ol_zimmerberg_016',
                ],
            ],
        ];
        return $collections[$key] ?? null;
    }

    protected function renderTodo(string $text): string {
        $text = trim($text);
        $display = $text !== '' ? $text : 'Diese Stelle muss noch angepasst werden.';
        $esc_display = htmlspecialchars($display, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return "<div class='olz-embed olz-embed-todo'>⚠ TODO: {$esc_display}</div>";
    }

    protected function renderError(string $message): string {
        $esc_message = htmlspecialchars($message, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return "<span class='olz-embed olz-embed-error'>[Embed-Fehler: {$esc_message}]</span>";
    }
}
