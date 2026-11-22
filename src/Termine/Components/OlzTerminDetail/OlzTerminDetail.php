<?php

namespace Olz\Termine\Components\OlzTerminDetail;

use Doctrine\Common\Collections\Criteria;
use Olz\Common\Components\OlzEventData\OlzEventData;
use Olz\Common\Components\OlzFooter\OlzFooter;
use Olz\Common\Components\OlzHeader\OlzHeader;
use Olz\Common\Components\OlzLocationMap\OlzLocationMap;
use Olz\Common\Components\OlzRootComponent;
use Olz\Common\Utils\HttpParams;
use Olz\Entity\News\NewsEntry;
use Olz\Entity\Termine\Termin;
use Olz\Entity\Termine\TerminLabel;
use Olz\Entity\Termine\TerminNotification;
use Olz\News\Components\OlzNewsListItem\OlzNewsListItem;
use Olz\Termine\Components\OlzTermineListItem\OlzTermineListItem;
use Olz\Users\Components\OlzUserInfoModal\OlzUserInfoModal;

/** @extends HttpParams<array{von?: ?string}> */
class OlzTerminDetailParams extends HttpParams {
}

/** @extends OlzRootComponent<array{id: int}> */
class OlzTerminDetail extends OlzRootComponent {
    public function hasAccess(): bool {
        return true;
    }

    public function searchSqlWhenHasAccess(array $terms): string|array|null {
        $code_href = $this->envUtils()->getCodeHref();
        $today_iso = $this->dateUtils()->getIsoToday();
        $where = implode(' AND ', array_map(function ($term) {
            $date_sql = '';
            $term_date_range = $this->dateUtils()->parseDateTimeRange($term);
            if ($term_date_range !== null) {
                $query_start = $term_date_range['start']->format('Y-m-d');
                $query_end = $term_date_range['end']->format('Y-m-d');
                $date_sql = <<<ZZZZZZZZZZ
                    OR (
                        t.start_date < '{$query_end}'
                        AND IFNULL(t.end_date, t.start_date) >= '{$query_start}'
                    )
                    ZZZZZZZZZZ;
            }
            return <<<ZZZZZZZZZZ
                (
                    t.title LIKE '%{$term}%'
                    OR t.text LIKE '%{$term}%'
                    OR tl.name LIKE '%{$term}%'
                    {$date_sql}
                )
                ZZZZZZZZZZ;
        }, $terms));
        return [
            'with' => [
                <<<ZZZZZZZZZZ
                    base_termine AS (
                        SELECT
                            CONCAT('{$code_href}termine/', t.id) AS link,
                            '{$code_href}assets/icns/termine_type_all_20.svg' AS icon,
                            t.start_date AS date,
                            CONCAT('Termin: ', t.title) AS title,
                            CONCAT(IFNULL(tl.name, ''), ' ', IFNULL(t.text, ''), ' Typ: ', (
                                SELECT GROUP_CONCAT(l.name ORDER BY l.position ASC SEPARATOR ', ')
                                FROM
                                    termin_label_map tlm
                                    JOIN termin_labels l ON (l.id = tlm.label_id)
                                WHERE tlm.termin_id = t.id
                                GROUP BY t.id
                            )) AS text,
                            DATEDIFF(t.start_date, '{$today_iso}') AS diffdays
                        FROM termine t LEFT JOIN termin_locations tl ON (t.location_id = tl.id)
                        WHERE
                            t.deleted_at IS NULL
                            AND {$this->termineUtils()->getIsNotArchivedSql('t')}
                            AND {$where}
                    )
                    ZZZZZZZZZZ,
            ],
            'query' => <<<'ZZZZZZZZZZ'
                SELECT
                    link, icon, date, title, text,
                    CASE
                        WHEN diffdays < -30 THEN 0.7
                        WHEN diffdays <= 0 THEN 1.0 + diffdays * 0.3 / 30.0
                        WHEN diffdays < 100 THEN 1.0
                        WHEN diffdays < 400 THEN 1.0 - (diffdays - 100) * 0.3 / 300.0
                        ELSE 0.7
                    END AS time_relevance
                FROM base_termine
                ZZZZZZZZZZ,
        ];
    }

    public function getPageTitle(): string {
        return "";
    }

    public function getPageDescription(): string {
        return "";
    }

    public function getHtmlWhenHasAccess(mixed $args): string {
        $this->httpUtils()->validateGetParams(OlzTerminDetailParams::class);

        $code_href = $this->envUtils()->getCodeHref();
        $code_path = $this->envUtils()->getCodePath();
        $data_path = $this->envUtils()->getDataPath();
        $date_utils = $this->dateUtils();
        $today = $date_utils->getIsoToday();
        $entityManager = $this->dbUtils()->getEntityManager();
        $user = $this->authUtils()->getCurrentUser();
        $is_member = $this->authUtils()->hasPermission('termine') || ($user?->isMember() ?? false);
        $id = $args['id'];

        $termin_repo = $entityManager->getRepository(Termin::class);
        $is_not_archived = $this->termineUtils()->getIsNotArchivedCriteria();
        $criteria = Criteria::create()
            ->where(Criteria::expr()->andX(
                $is_not_archived,
                Criteria::expr()->eq('id', $id),
                Criteria::expr()->isNull('deleted_at'),
            ))
            ->setFirstResult(0)
            ->setMaxResults(1)
        ;
        $termine = $termin_repo->matching($criteria);
        $num_termine = $termine->count();
        $is_archived = $num_termine !== 1;

        if ($is_archived && !$this->authUtils()->hasPermission('any')) {
            $this->httpUtils()->dieWithHttpError(404);
            throw new \Exception('should already have failed');
        }

        $termin = $this->getTerminById($id);

        if (!$termin) {
            $this->httpUtils()->dieWithHttpError(404);
            throw new \Exception('should already have failed');
        }

        $title = $termin->getTitle() ?? '';
        $termin_year = $termin->getStartDate()->format('Y');
        $this_year = $this->dateUtils()->getCurrentDateInFormat('Y');
        $maybe_date = ($termin_year !== $this_year) ? " {$termin_year}" : '';
        $title = "{$title}{$maybe_date}";
        $text = $termin->getText() ?? '';
        $parent_termin = $termin->getParentTermin();
        $back_link = $parent_termin
            ? "{$code_href}termine/{$parent_termin->getId()}"
            : "{$code_href}termine";
        $out = OlzHeader::render([
            'back_link' => $back_link,
            'title' => "{$title} - Termine",
            'description' => "{$text}",
            'norobots' => $is_archived,
            'canonical_url' => "{$code_href}termine/{$id}",
        ]);

        $out .= "<div class='content-full'>";

        $start_date = $termin->getStartDate();
        $end_date = $termin->getEndDate() ?? null;
        $start_time = $termin->getStartTime() ?? null;
        $end_time = $termin->getEndTime() ?? null;
        $organizer = $termin->getOrganizerUser();
        $labels = [...$termin->getLabels()];
        $latitude = $termin->getLatitude() ?? 0;
        $longitude = $termin->getLongitude() ?? 0;
        $solv_uid = $termin->getSolvId();
        $termin_location = $termin->getLocation();
        $has_olz_location = ($latitude > 0 && $longitude > 0);
        $has_termin_location = (
            $termin_location
            && $termin_location->getLatitude() > 0
            && $termin_location->getLongitude() > 0
        );
        $lat = null;
        $lng = null;
        $location_name = null;
        if ($has_termin_location) {
            $lat = $termin_location->getLatitude();
            $lng = $termin_location->getLongitude();
            $location_name = $termin_location->getName();
        }
        if ($has_olz_location) {
            $lat = $latitude;
            $lng = $longitude;
            $location_name = null;
        }
        $has_location = $has_olz_location || $has_termin_location;
        $image_ids = $termin->getImageIds();

        $out .= OlzEventData::render([
            'name' => $title,
            'start_date' => $date_utils->olzDate('jjjj-mm-tt', $start_date),
            'end_date' => $end_date ? $date_utils->olzDate('jjjj-mm-tt', $end_date) : null,
            'location' => $has_location ? [
                'lat' => $lat,
                'lng' => $lng,
                'name' => $location_name,
            ] : null,
        ]);

        $out .= "<div class='olz-termin-detail'>";

        if ($parent_termin) {
            $out .= "<div class='parent-termin-container'>";
            $out .= OlzTermineListItem::render([
                'id' => $parent_termin->getId() ?? 0,
                'owner_user_id' => $parent_termin->getOwnerUser()?->getId(),
                'start_date' => $parent_termin->getStartDate()->format('Y-m-d'),
                'start_time' => $parent_termin->getStartTime()?->format('H:i:s'),
                'end_date' => $parent_termin->getEndDate()?->format('Y-m-d'),
                'end_time' => $parent_termin->getEndTime()?->format('H:i:s'),
                'organizer_user_id' => $parent_termin->getOrganizerUser()?->getId(),
                'title' => $parent_termin->getTitle(),
                'text' => $parent_termin->getText(),
                'labels' => $parent_termin->getLabels(),
                'image_ids' => $parent_termin->getImageIds(),
                'location_id' => $parent_termin->getLocation()?->getId(),
            ]);
            $out .= "</div>";
        }

        $out .= "<div class='preview'>";
        // Bild anzeigen
        if (count($image_ids) > 0) {
            $out .= $this->imageUtils()->olzImage(
                'termine',
                $id,
                $image_ids[0],
                840
            );
        // Karte zeigen
        } elseif ($has_location) {
            $out .= OlzLocationMap::render([
                'latitude' => $lat,
                'longitude' => $lng,
                'zoom' => 13,
            ]);
        }
        // Date & Title
        $pretty_date = $this->dateUtils()->formatDateTimeRange(
            $start_date->format('Y-m-d'),
            $start_time?->format('H:i:s'),
            $end_date?->format('Y-m-d'),
            $end_time?->format('H:i:s'),
            $format = 'long',
        );
        $out .= "<div class='title-date-container'>";
        $esc_title = $this->htmlUtils()->renderRaw($title);
        $out .= "<h1>{$esc_title}</h1>";
        $out .= "<h4>{$pretty_date}</h4>";
        $out .= "</div>";

        // Editing Tools
        $is_owner = $user && intval($termin->getOwnerUser()?->getId() ?? 0) === intval($user->getId());
        $is_organizer = $user && intval($termin->getOrganizerUser()?->getId() ?? 0) === intval($user->getId());
        $has_termine_permissions = $this->authUtils()->hasPermission('termine');
        $can_edit = $is_owner || $is_organizer || $has_termine_permissions;
        $add_termin_notification_admin = '';
        if ($can_edit) {
            $json_id = json_encode($id);
            $out .= <<<ZZZZZZZZZZ
                <div class='actions-container'>
                    <button
                        id='edit-termin-button'
                        class='btn btn-auth'
                        onclick='return olz.editTermin({$json_id})'
                    >
                        <img src='{$code_href}assets/icns/edit_16.svg' class='noborder' />
                        Bearbeiten
                    </button>
                </div>
                ZZZZZZZZZZ;
            $add_termin_notification_admin = <<<ZZZZZZZZZZ
                <div>
                    <button
                        id='add-termin-notification-button'
                        class='btn btn-auth btn-sm'
                        onclick='return olz.addTerminNotification({$json_id})'
                    >
                        <img src='{$code_href}assets/icns/new_16.svg' class='noborder' />
                        Neue Benachrichtigung
                    </button>
                </div>
                ZZZZZZZZZZ;
        }

        $out .= "</div>"; // preview

        $labels_html = implode('', array_map(function (TerminLabel $label) use ($code_path, $code_href) {
            $ident = $label->getIdent();
            $serialized_filter = $this->termineUtils()->serialize([
                'typ' => $ident,
                'datum' => 'bevorstehend',
            ]);
            // TODO: Remove fallback mechanism?
            $fallback_path = "{$code_path}assets/icns/termine_type_{$ident}_20.svg";
            $fallback_href = is_file($fallback_path)
                ? "{$code_href}assets/icns/termine_type_{$ident}_20.svg" : null;
            $icon_href = $label->getIcon() ? $label->getFileHref($label->getIcon()) : $fallback_href;
            $esc_name = htmlspecialchars($label->getName());
            return $icon_href ? <<<ZZZZZZZZZZ
                <a href='{$code_href}termine?filter={$serialized_filter}' class='filter'>
                    <img src='{$icon_href}' alt='' class='type-icon'>{$esc_name}
                </a>
                ZZZZZZZZZZ : '';
        }, $labels));
        $out .= "<div class='filters'>{$labels_html}</div>";

        if ($organizer) {
            $pretty_organizer = OlzUserInfoModal::render(['user' => $organizer]);
            $out .= "<div>Organisator: {$pretty_organizer}</div><br>";
        }

        if ($solv_uid) {
            // SOLV-Übersicht-Link zeigen
            $out .= "<h4><a href='https://www.o-l.ch/cgi-bin/fixtures?&mode=show&unique_id={$solv_uid}' target='_blank' class='linkol'>O-L.ch</a></h4>\n";
        }

        $sub_termine = $termin_repo->findBy(['parent_termin' => $termin], [
            'start_date' => 'ASC',
            'start_time' => 'ASC',
        ]);
        foreach ($sub_termine as $sub_termin) {
            $out .= OlzTermineListItem::render([
                'id' => $sub_termin->getId() ?? 0,
                'owner_user_id' => $sub_termin->getOwnerUser()?->getId(),
                'start_date' => $sub_termin->getStartDate()->format('Y-m-d'),
                'start_time' => $sub_termin->getStartTime()?->format('H:i:s'),
                'end_date' => $sub_termin->getEndDate()?->format('Y-m-d'),
                'end_time' => $sub_termin->getEndTime()?->format('H:i:s'),
                'organizer_user_id' => $sub_termin->getOrganizerUser()?->getId(),
                'title' => $sub_termin->getTitle(),
                'text' => $sub_termin->getText(),
                'labels' => $sub_termin->getLabels(),
                'image_ids' => $sub_termin->getImageIds(),
                'location_id' => $sub_termin->getLocation()?->getId(),
            ]);
        }

        // Text
        $text_html = $this->htmlUtils()->renderMarkdown($text, [
            // TODO: Do NOT ever allow!
            'html_input' => $start_date->format('Y') > '2020' ? 'escape' : 'allow',
        ]);
        $text_html = $termin->replaceImagePaths($text_html);
        $text_html = $termin->replaceFilePaths($text_html);
        if ($termin->getDeadline() && $termin->getDeadline() != "0000-00-00") {
            $text_html .= ($text_html == "" ? "" : "<br />")."Meldeschluss: ".$date_utils->olzDate("t. MM ", $termin->getDeadline());
        }
        $out .= "<div class='text'>".$text_html."</div>";

        // Link
        $link = '';
        if ($solv_uid && $start_date->format('Y-m-d') <= $today && !preg_match('/(Rangliste|Resultat)/', $link)) {
            // SOLV Ranglisten-Link zeigen
            $link .= "<div><a href='http://www.o-l.ch/cgi-bin/results?unique_id={$solv_uid}&club=zimmerberg' target='_blank' class='linkol'>Rangliste</a></div>\n";
        }
        $result_filename = "{$termin_year}-termine-{$id}.xml";
        if (is_file("{$data_path}results/{$result_filename}")) {
            // OLZ Ranglisten-Link zeigen
            $link .= "<div><a href='{$code_href}apps/resultate?file={$result_filename}' target='_blank' class='linkext'>Ranglisten</a></div>\n";
        } elseif ($can_edit) {
            // OLZ Rangliste-hochladen-Link zeigen
            $link .= "<div><a href='{$code_href}apps/resultate?file={$result_filename}' target='_blank' class='linkext'>Rangliste hochladen</a></div>\n";
        }
        $link = str_replace("&", "&amp;", str_replace("&amp;", "&", $link));
        $link = str_replace("www.solv.ch", "www.o-l.ch", $link);
        $out .= "<div class='links'>".$link."</div>";

        // Intern
        $documentation = $termin->getDocumentation() ?? '';
        if ($is_member && $documentation !== '') {
            $documentation_html = $this->htmlUtils()->renderMarkdown($documentation);
            $documentation_html = $termin->replaceImagePaths($documentation_html);
            $documentation_html = $termin->replaceFilePaths($documentation_html);
            $out .= <<<ZZZZZZZZZZ
                <div class='documentation auth-section'>
                    <h2>Intern (nur für OLZ-Mitglieder sichtbar)</h2>
                    {$documentation_html}
                </div>
                ZZZZZZZZZZ;
        }

        // Karte zeigen
        if ($has_location) {
            if ($location_name !== null) {
                $esc_location_name = htmlspecialchars($location_name);
                $location_maybe_link = $esc_location_name;
                if ($this->authUtils()->hasPermission('termine')) {
                    $location_maybe_link = "<a href='{$code_href}termine/orte/{$termin_location->getId()}' class='linkmap'>{$esc_location_name}</a>";
                }
                $out .= "<h3>Ort: {$location_maybe_link}</h3>";
            } else {
                $out .= "<h3>Ort</h3>";
            }
            $out .= OlzLocationMap::render([
                'name' => $location_name ?? '',
                'latitude' => $lat,
                'longitude' => $lng,
                'zoom' => 13,
            ]);
            if ($has_termin_location) {
                $details = $termin_location->getDetails() ?? '';
                $details_html = $this->htmlUtils()->renderMarkdown($details);
                $details_html = $termin_location->replaceImagePaths($details_html);
                $details_html = $termin_location->replaceFilePaths($details_html);
                $out .= $details_html;

                $location_image_ids = $termin_location->getImageIds();
                if (count($location_image_ids) > 0) {
                    $out .= "<div class='lightgallery gallery-container'>";
                    foreach ($location_image_ids as $image_id) {
                        $out .= "<div class='gallery-image'>";
                        $out .= $this->imageUtils()->olzImage(
                            'termin_locations',
                            $termin_location->getId(),
                            $image_id,
                            128,
                            'gallery[myset]'
                        );
                        $out .= "</div>";
                    }
                    $out .= "</div>";
                }
            }
        }

        // Reactions
        $json_id = json_encode($id);
        $linked_reactions = $this->htmlUtils()->getLinkedReactions($text_html);
        $json_reactions = json_encode($linked_reactions) ?: '[]';
        $out .= "<div id='termin-reactions'></div><script>olz.initTerminReactions({$json_id}, {$json_reactions});</script>";

        // News
        $has_blog = $this->authUtils()->hasPermission('kaderblog', $user);
        $has_roles = !empty($this->authUtils()->getAuthenticatedRoles());
        $json_mode = htmlentities(json_encode($has_roles ? ($has_blog ? 'account_with_all' : 'account_with_aktuell') : ($has_blog ? 'account_with_blog' : 'account')) ?: '');
        $add_termin_news_admin = '';
        if ($this->authUtils()->hasPermission('any')) {
            $add_termin_news_admin = <<<ZZZZZZZZZZ
                <button
                    id='add-termin-news-button'
                    class='btn btn-auth btn-sm'
                    onclick='return olz.addTerminNewsEntry({$json_id}, {$json_mode})'
                >
                    <img src='{$code_href}assets/icns/new_16.svg' class='noborder' />
                    Neuer News-Eintrag
                </button>
                ZZZZZZZZZZ;
        }
        $out .= "<div id='termin-news'>";
        $news_repo = $this->entityManager()->getRepository(NewsEntry::class);
        $news_entries = $news_repo->findBy(
            ['termin' => $termin],
            [
                'published_date' => 'DESC',
                'published_time' => 'DESC',
            ],
        );
        $num_news_entries = count($news_entries);
        $out .= $add_termin_news_admin;
        if ($num_news_entries === 0) {
            $out .= "<p><i>Keine News-Einträge</i></p>";
        } else {
            foreach ($news_entries as $news_entry) {
                $out .= OlzNewsListItem::render([
                    'json_mode' => $json_mode,
                    'news_entry' => $news_entry,
                ]);
            }
        }
        $out .= "</div>";

        // Termin Notifications
        if ($can_edit) {
            $termin_notification_repo = $this->entityManager()->getRepository(TerminNotification::class);
            $termin_notifications = $termin_notification_repo->findBy(
                ['termin' => $termin],
                ['fires_earlier_seconds' => 'DESC'],
            );
            $num_termin_notifications = count($termin_notifications);
            $out .= "<div id='termin-notifications'>";
            if ($num_termin_notifications === 0) {
                $out .= "<p><i>Keine Benachrichtigungen</i></p>";
                $out .= $add_termin_notification_admin;
            } else {
                $out .= $add_termin_notification_admin;
                $out .= "<table id='termin-notifications-table' class='boxy'>";
                $out .= "<tr><th>Zeitpunkt</th><th>Titel</th><th>Empfänger</th></tr>";
                foreach ($termin_notifications as $termin_notification) {
                    $out .= "<tr class='termin-notification'>";
                    $json_id = json_encode(intval($termin_notification->getId()));
                    $row_admin = <<<ZZZZZZZZZZ
                        <button
                            id='edit-termin-notification-button-{$json_id}'
                            class='btn btn-outline-auth btn-sm edit-termin-notification-button'
                            onclick='return olz.editTerminNotification({$json_id})'
                        >
                            <img src='{$code_href}assets/icns/edit_16.svg' class='noborder' />
                        </button>
                        ZZZZZZZZZZ;
                    $pretty_fires_earlier = $this->dateUtils()->formatDateInterval(
                        $termin_notification->getFiresEarlierSeconds()
                    );
                    $pretty_recipients = implode('', array_map(
                        fn ($recipient) => "<div>".htmlspecialchars($recipient)."</div>",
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
        }

        $out .= "</div>"; // olz-termin-detail
        $out .= "</div>"; // content-full

        $out .= OlzFooter::render();

        return $out;
    }

    protected function getTerminById(int $id): ?Termin {
        $termin_repo = $this->entityManager()->getRepository(Termin::class);
        return $termin_repo->findOneBy([
            'id' => $id,
            'deleted_at' => null,
        ]);
    }
}
