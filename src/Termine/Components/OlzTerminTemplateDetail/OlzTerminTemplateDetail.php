<?php

namespace Olz\Termine\Components\OlzTerminTemplateDetail;

use Olz\Common\Components\OlzFooter\OlzFooter;
use Olz\Common\Components\OlzHeader\OlzHeader;
use Olz\Common\Components\OlzLocationMap\OlzLocationMap;
use Olz\Common\Components\OlzRootComponent;
use Olz\Common\Utils\HttpParams;
use Olz\Entity\Termine\TerminLabel;
use Olz\Entity\Termine\TerminNotificationTemplate;
use Olz\Entity\Termine\TerminTemplate;
use Olz\Users\Components\OlzUserInfoModal\OlzUserInfoModal;

/** @extends HttpParams<array{filter?: ?string}> */
class OlzTerminTemplateDetailParams extends HttpParams {
}

/** @extends OlzRootComponent<array{id: int}> */
class OlzTerminTemplateDetail extends OlzRootComponent {
    public function hasAccess(): bool {
        return $this->authUtils()->hasPermission('termine');
    }

    public function searchSqlWhenHasAccess(array $terms): string|array|null {
        $code_href = $this->envUtils()->getCodeHref();
        $where = implode(' AND ', array_map(function ($term) {
            return <<<ZZZZZZZZZZ
                (
                    tt.title LIKE '%{$term}%'
                    OR tt.text LIKE '%{$term}%'
                    OR tl.name LIKE '%{$term}%'
                )
                ZZZZZZZZZZ;
        }, $terms));
        return <<<ZZZZZZZZZZ
            SELECT
                CONCAT('{$code_href}termine/vorlagen/', tt.id) AS link,
                '{$code_href}assets/icns/termine_type_all_20.svg' AS icon,
                NULL AS date,
                CONCAT('Termin-Vorlage: ', tt.title) AS title,
                CONCAT(IFNULL(tl.name, ''), ' ', IFNULL(tt.text, ''), ' Typ: ', (
                    SELECT GROUP_CONCAT(l.name ORDER BY l.position ASC SEPARATOR ', ')
                    FROM
                        termin_template_label_map ttlm
                        JOIN termin_labels l ON (l.id = ttlm.label_id)
                    WHERE ttlm.termin_template_id = tt.id
                    GROUP BY tt.id
                )) AS text,
                1.0 AS time_relevance
            FROM termin_templates tt LEFT JOIN termin_locations tl ON (tt.location_id = tl.id)
            WHERE
                tt.deleted_at IS NULL
                AND {$where}
            ZZZZZZZZZZ;
    }

    public function getPageTitle(): string {
        return "";
    }

    public function getPageDescription(): string {
        return "";
    }

    public function getHtmlWhenHasAccess(mixed $args): string {
        $this->httpUtils()->validateGetParams(OlzTerminTemplateDetailParams::class);

        $code_href = $this->envUtils()->getCodeHref();
        $code_path = $this->envUtils()->getCodePath();
        $id = $args['id'];

        $termin_template = $this->getTerminTemplateById($id);

        if (!$termin_template) {
            $this->httpUtils()->dieWithHttpError(404);
            throw new \Exception('should already have failed');
        }

        $title = $termin_template->getTitle() ?? '';
        $back_link = "{$code_href}termine/vorlagen";
        $out = OlzHeader::render([
            'back_link' => $back_link,
            'title' => "{$title} - Vorlagen",
            'description' => "Vorlagen, um OL Zimmerberg-Termine zu erstellen.",
            'norobots' => true,
            'auth_only' => true,
        ]);

        // Creation Tools
        $esc_template_id = json_encode($id);
        $creation_tools = <<<ZZZZZZZZZZ
            <div>
                <button
                    id='create-termin-template-button'
                    class='btn btn-auth'
                    onclick='return olz.initOlzEditTerminModal(undefined, {$esc_template_id})'
                >
                    <img src='{$code_href}assets/icns/new_16.svg' class='noborder' />
                    Neuer Termin aus dieser Vorlage
                </button>
            </div>
            ZZZZZZZZZZ;

        $out .= <<<ZZZZZZZZZZ
            <div class='content-right'>
                <div style='padding:4px 3px 10px 3px;'>
                    {$creation_tools}
                </div>
            </div>
            <div class='content-middle'>
            ZZZZZZZZZZ;

        $start_time = $termin_template->getStartTime() ?? '';
        $duration_seconds = $termin_template->getDurationSeconds() ?? '';
        $title = $this->htmlUtils()->renderRaw($termin_template->getTitle() ?? '');
        $text = $termin_template->getText() ?? '';
        $documentation = $termin_template->getDocumentation() ?? '';
        $organizer = $termin_template->getOrganizerUser();
        $labels = [...$termin_template->getLabels()];
        $termin_location = $termin_template->getLocation();
        $image_ids = $termin_template->getImageIds();

        $out .= "<div class='olz-termin-template-detail'>";

        // Editing Tools
        $json_id = json_encode($id);
        $out .= <<<ZZZZZZZZZZ
            <div>
                <button
                    id='edit-termin-template-button'
                    class='btn btn-auth'
                    onclick='return olz.editTerminTemplate({$json_id})'
                >
                    <img src='{$code_href}assets/icns/edit_16.svg' class='noborder' />
                    Bearbeiten
                </button>
            </div>
            ZZZZZZZZZZ;
        $add_termin_notification_template_admin = <<<ZZZZZZZZZZ
            <div>
                <button
                    id='add-termin-notification-template-button'
                    class='btn btn-auth'
                    onclick='return olz.addTerminNotificationTemplate({$json_id})'
                >
                    <img src='{$code_href}assets/icns/new_16.svg' class='noborder' />
                    Neue Benachrichtigung
                </button>
            </div>
            ZZZZZZZZZZ;

        $pretty_date = '(irgendwann)';
        $duration_interval = \DateInterval::createFromDateString("+{$duration_seconds} seconds");
        if ($start_time) {
            $end_time = (clone $start_time)->add($duration_interval);
            $pretty_date = $duration_seconds
                ? $start_time->format('H:i')." – ".$end_time->format('H:i')
                : $start_time->format('H:i');
        }
        $labels_html = implode('', array_map(function (TerminLabel $label) use ($code_path, $code_href) {
            $ident = $label->getIdent();
            // TODO: Remove fallback mechanism?
            $fallback_path = "{$code_path}assets/icns/termine_type_{$ident}_20.svg";
            $fallback_href = is_file($fallback_path)
                ? "{$code_href}assets/icns/termine_type_{$ident}_20.svg" : null;
            $icon_href = $label->getIcon() ? $label->getFileHref($label->getIcon()) : $fallback_href;
            return $icon_href ? <<<ZZZZZZZZZZ
                <div class='filter'>
                    <img src='{$icon_href}' alt='' class='type-icon'>{$label->getName()}
                </div>
                ZZZZZZZZZZ : '';
        }, $labels));
        $out .= "<h5>{$pretty_date}</h5>";
        $out .= "<h1>{$title}</h1>";
        $out .= "<div class='filters'>{$labels_html}</div>";
        if ($organizer) {
            $pretty_organizer = OlzUserInfoModal::render(['user' => $organizer]);
            $out .= "<div>Organisator: {$pretty_organizer}</div><br>";
        }

        if ($termin_location) {
            $out .= OlzLocationMap::render([
                'name' => $termin_location->getName(),
                'latitude' => $termin_location->getLatitude(),
                'longitude' => $termin_location->getLongitude(),
                'zoom' => 13,
            ]);
        }

        $text_html = $this->htmlUtils()->renderMarkdown($text);
        $text_html = $termin_template->replaceImagePaths($text_html);
        $text_html = $termin_template->replaceFilePaths($text_html);
        $out .= "<div class='text'>{$text_html}</div>";

        if ($documentation !== '') {
            $documentation_html = $this->htmlUtils()->renderMarkdown($documentation);
            $documentation_html = $termin_template->replaceImagePaths($documentation_html);
            $documentation_html = $termin_template->replaceFilePaths($documentation_html);
            $out .= <<<ZZZZZZZZZZ
                <div class='documentation auth-section'>
                    <h2>Intern (nur für OLZ-Mitglieder sichtbar)</h2>
                    {$documentation_html}
                </div>
                ZZZZZZZZZZ;
        }

        if (count($image_ids) > 0) {
            $out .= "<h3>Bilder</h3><div class='lightgallery gallery-container'>";
            foreach ($image_ids as $image_id) {
                $out .= "<div class='gallery-image'>";
                $out .= $this->imageUtils()->olzImage(
                    'termin_templates',
                    $id,
                    $image_id,
                    128,
                    'gallery[myset]'
                );
                $out .= "</div>";
            }
            $out .= "</div>";
        }

        // Reactions
        $linked_reactions = $this->htmlUtils()->getLinkedReactions($text_html);
        $json_reactions = json_encode($linked_reactions) ?: '[]';
        $out .= "<div id='termin-template-reactions'></div><script>olz.initTerminTemplateReactions({$json_reactions});</script>";

        // Termin Notification Templates
        $termin_notification_repo = $this->entityManager()->getRepository(TerminNotificationTemplate::class);
        $termin_notifications = $termin_notification_repo->findBy(
            ['termin_template' => $termin_template],
            ['fires_earlier_seconds' => 'DESC'],
        );
        $num_termin_notifications = count($termin_notifications);
        $out .= "<div id='termin-notification-templates'>";
        if ($num_termin_notifications === 0) {
            $out .= "<p><i>Keine Benachrichtigungen</i></p>";
            $out .= $add_termin_notification_template_admin;
        } else {
            $out .= $add_termin_notification_template_admin;
            $out .= "<table id='termin-notification-templates-table' class='boxy'>";
            $out .= "<tr><th>Zeitpunkt</th><th>Titel</th><th>Empfänger</th></tr>";
            foreach ($termin_notifications as $termin_notification) {
                $out .= "<tr class='termin-notification-template'>";
                $json_id = json_encode(intval($termin_notification->getId()));
                $row_admin = <<<ZZZZZZZZZZ
                    <button
                        id='edit-termin-notification-template-button-{$json_id}'
                        class='btn btn-outline-auth btn-sm edit-termin-notification-template-button'
                        onclick='return olz.editTerminNotificationTemplate({$json_id})'
                    >
                        <img src='{$code_href}assets/icns/edit_16.svg' class='noborder' />
                    </button>
                    ZZZZZZZZZZ;
                $pretty_fires_earlier = $this->dateUtils()->formatDateInterval(
                    $termin_notification->getFiresEarlierSeconds()
                );
                $pretty_recipients = implode('', array_map(
                    fn ($recipient) => "<div>{$recipient}</div>",
                    $this->termineUtils()->formatNotificationRecipients($termin_notification),
                ));
                $out .= "<td>{$row_admin}{$pretty_fires_earlier} vorher</td>";
                $out .= "<td><b>".$this->htmlUtils()->renderRaw($termin_notification->getTitle())."</b></td>";
                $out .= "<td>{$pretty_recipients}</td>";
                $out .= "</tr>";
            }
            $out .= "</table>";
        }
        $out .= "</div>";

        $out .= "</div>"; // olz-termin-template-detail
        $out .= "</div>"; // content-middle

        $out .= OlzFooter::render();

        return $out;
    }

    protected function getTerminTemplateById(int $id): ?TerminTemplate {
        $termin_template_repo = $this->entityManager()->getRepository(TerminTemplate::class);
        return $termin_template_repo->findOneBy([
            'id' => $id,
            'deleted_at' => null,
        ]);
    }
}
