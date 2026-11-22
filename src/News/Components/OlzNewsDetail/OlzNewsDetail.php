<?php

// =============================================================================
// Alle Neuigkeiten rund um die OL Zimmerberg
// =============================================================================

namespace Olz\News\Components\OlzNewsDetail;

use Doctrine\Common\Collections\Criteria;
use Olz\Common\Components\OlzFooter\OlzFooter;
use Olz\Common\Components\OlzHeader\OlzHeader;
use Olz\Common\Components\OlzRootComponent;
use Olz\Common\Utils\HttpParams;
use Olz\Entity\News\NewsEntry;
use Olz\News\Components\OlzArticleMetadata\OlzArticleMetadata;
use Olz\News\Components\OlzAuthorBadge\OlzAuthorBadge;
use Olz\News\Utils\NewsUtils;
use Olz\Termine\Components\OlzTermineListItem\OlzTermineListItem;

/** @extends HttpParams<array{von?: ?string}> */
class OlzNewsDetailParams extends HttpParams {
}

/** @extends OlzRootComponent<array{id: ?int}> */
class OlzNewsDetail extends OlzRootComponent {
    public function hasAccess(): bool {
        return true;
    }

    public function searchSqlWhenHasAccess(array $terms): string|array|null {
        $code_href = $this->envUtils()->getCodeHref();
        $today_iso = $this->dateUtils()->getIsoToday();
        $pretty_format_sql = "CASE ".implode('', array_map(function ($entry) {
            $esc_ident = $this->generalUtils()->internalSqlEscape($entry['ident']);
            $esc_name = $this->generalUtils()->internalSqlEscape($entry['name']);
            return "WHEN format = '{$esc_ident}' THEN '{$esc_name}'";
        }, NewsUtils::ALL_FORMAT_OPTIONS))." ELSE format END";
        $where = implode(' AND ', array_map(function ($term) {
            $date_sql = $this->searchUtils()->getDateSql('published_date', $term) ?? '0';
            return <<<ZZZZZZZZZZ
                (
                    title LIKE '%{$term}%'
                    OR teaser LIKE '%{$term}%'
                    OR content LIKE '%{$term}%'
                    OR {$date_sql}
                )
                ZZZZZZZZZZ;
        }, $terms));
        return [
            'with' => [
                <<<ZZZZZZZZZZ
                    base_news AS (
                        SELECT
                            CONCAT('{$code_href}news/', id) AS link,
                            CONCAT('{$code_href}assets/icns/entry_type_', format, '_20.svg') AS icon,
                            published_date AS date,
                            CONCAT('News (', {$pretty_format_sql}, '): ', title) AS title,
                            CONCAT(IFNULL(teaser, ''), ' ', IFNULL(content, '')) AS text,
                            DATEDIFF(published_date, '{$today_iso}') AS diffdays
                        FROM news
                        WHERE
                            deleted_at IS NULL
                            AND {$this->newsUtils()->getIsNotArchivedSql()}
                            AND {$where}
                    )
                    ZZZZZZZZZZ,
            ],
            'query' => <<<'ZZZZZZZZZZ'
                    SELECT
                        link, icon, date, title, text,
                        CASE
                            WHEN diffdays < -400 THEN 0.7
                            WHEN diffdays < -100 THEN 1.0 + (diffdays + 100) * 0.3 / 300.0
                            WHEN diffdays < 100 THEN 1.0
                            ELSE 0.1
                        END AS time_relevance
                    FROM base_news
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
        $this->httpUtils()->validateGetParams(OlzNewsDetailParams::class);
        $code_href = $this->envUtils()->getCodeHref();
        $db = $this->dbUtils()->getDb();
        $entityManager = $this->dbUtils()->getEntityManager();
        $user = $this->authUtils()->getCurrentUser();
        $id = $args['id'] ?? null;

        $news_repo = $entityManager->getRepository(NewsEntry::class);
        $is_not_archived = $this->newsUtils()->getIsNotArchivedCriteria();
        $criteria = Criteria::create()
            ->where(Criteria::expr()->andX(
                $is_not_archived,
                Criteria::expr()->eq('id', $id),
                Criteria::expr()->isNull('deleted_at'),
            ))
            ->setFirstResult(0)
            ->setMaxResults(1)
        ;
        $news_entries = $news_repo->matching($criteria);
        $num_news_entries = $news_entries->count();
        $is_archived = $num_news_entries !== 1;

        if ($is_archived && !$this->authUtils()->hasPermission('any')) {
            $this->httpUtils()->dieWithHttpError(404);
            throw new \Exception('should already have failed');
        }

        $article_metadata = "";
        try {
            $article_metadata = OlzArticleMetadata::render(['id' => intval($id)]);
        } catch (\Exception $exc) {
            $this->httpUtils()->dieWithHttpError(404);
            throw new \Exception('should already have failed');
        }

        $news_entry = $this->getNewsEntryById(intval($id));

        if (!$news_entry) {
            $this->httpUtils()->dieWithHttpError(404);
            throw new \Exception('should already have failed');
        }

        $format = $news_entry->getFormat();
        $title = $news_entry->getTitle();
        $teaser = $news_entry->getTeaser() ?? '';
        $content = $news_entry->getContent() ?? '';
        $published_date = $news_entry->getPublishedDate();
        $termin = $news_entry->getTermin();

        // Markdown
        // TODO: Do NOT ever allow!
        $html_input = ($format === 'forum' || $published_date->format('Y') > '2020')
            ? 'escape' : 'allow';
        $teaser = $this->htmlUtils()->renderMarkdown($teaser, [
            'html_input' => $html_input,
        ]);
        $content = $this->htmlUtils()->renderMarkdown($content, [
            'html_input' => $html_input,
        ]);

        // Datei- & Bildpfade
        $teaser = $news_entry->replaceImagePaths($teaser);
        $teaser = $news_entry->replaceFilePaths($teaser);
        $content = $news_entry->replaceImagePaths($content);
        $content = $news_entry->replaceFilePaths($content);

        $description = trim(strip_tags($teaser)) ?: trim(strip_tags($content));
        $back_link = $termin ? "{$code_href}termine/{$termin->getId()}" : "{$code_href}news";
        $out = OlzHeader::render([
            'back_link' => $back_link,
            'title' => "{$title} - News",
            'description' => $description,
            'norobots' => $is_archived,
            'canonical_url' => "{$code_href}news/{$id}",
            'additional_headers' => [
                $article_metadata,
            ],
        ]);

        $found_entry = array_find(
            NewsUtils::ALL_FORMAT_OPTIONS,
            fn ($entry) => $entry['ident'] === $format,
        );
        $this->generalUtils()->checkNotNull($found_entry, "No such format: {$format}");
        $name = $found_entry['name'];
        $icon = $found_entry['icon'] ?? null;
        $icon_html = "<img src='{$code_href}assets/icns/{$icon}' alt='' class='format-icon'>";
        $pretty_format = "{$icon_html}{$name}";

        $pretty_date = $this->dateUtils()->olzDate("tt.mm.jjjj", $news_entry->getPublishedDate());
        $author_user = $news_entry->getAuthorUser();
        $author_role = $news_entry->getAuthorRole();
        $author_name = $news_entry->getAuthorName();
        $author_email = $news_entry->getAuthorEmail();
        $pretty_author = OlzAuthorBadge::render([
            'news_id' => $news_entry->getId() ?: 0,
            'user' => $author_user,
            'role' => $author_role,
            'name' => $author_name,
            'email' => $author_email,
        ]);
        $image_ids = $news_entry->getImageIds();
        $num_images = count($image_ids);
        $download_all_link = $this->authUtils()->hasPermission('any')
            ? "<a href='{$code_href}news/{$id}/all.zip'>Alle herunterladen</a>" : '';

        $out .= <<<ZZZZZZZZZZ
            <div class='content-right'>
                <div style='padding:4px 3px 10px 3px;'>
                    <div id='format-info'><b>Format: </b>{$pretty_format}</div>
                    <div><b>Datum: </b>{$pretty_date}</div>
                    <div><b>Autor: </b>{$pretty_author}</div>
                    <div><b>Anzahl Bilder: </b>{$num_images}</div>
                    <div class='pretty'>{$download_all_link}</div>
                </div>
            </div>
            <div class='content-middle'>
            ZZZZZZZZZZ;

        $db->query("UPDATE news SET `counter`=`counter` + 1 WHERE `id`='{$id}'");

        $is_owner = $user && intval($news_entry->getOwnerUser()?->getId() ?? 0) === intval($user->getId());
        $has_news_permissions = $this->authUtils()->hasPermission('news');
        $can_edit = $is_owner || $has_news_permissions;
        $edit_admin = '';
        if ($can_edit) {
            $json_id = json_encode($id);
            $has_blog = $this->authUtils()->hasPermission('kaderblog', $user);
            $has_roles = !empty($this->authUtils()->getAuthenticatedRoles());
            $json_mode = htmlentities(json_encode($has_roles ? ($has_blog ? 'account_with_all' : 'account_with_aktuell') : ($has_blog ? 'account_with_blog' : 'account')) ?: '');
            $edit_admin = <<<ZZZZZZZZZZ
                <div>
                    <button
                        id='edit-news-button'
                        class='btn btn-auth'
                        onclick='return olz.editNews({$json_id}, {$json_mode})'
                    >
                        <img src='{$code_href}assets/icns/edit_16.svg' class='noborder' />
                        Bearbeiten
                    </button>
                </div>
                ZZZZZZZZZZ;
        }

        if ($termin) {
            $out .= OlzTermineListItem::render([
                'id' => intval($termin->getId()),
                'owner_user_id' => $termin->getOwnerUser()?->getId(),
                'start_date' => $termin->getStartDate()->format('Y-m-d'),
                'start_time' => $termin->getStartTime()?->format('H:i:s'),
                'end_date' => $termin->getEndDate()?->format('Y-m-d'),
                'end_time' => $termin->getEndTime()?->format('H:i:s'),
                'organizer_user_id' => $termin->getOrganizerUser()?->getId(),
                'title' => $termin->getTitle(),
                'text' => $termin->getText(),
                'labels' => $termin->getLabels(),
                'image_ids' => $termin->getImageIds(),
                'location_id' => $termin->getLocation()?->getId(),
            ]);
        }

        $out .= "<h1>{$edit_admin}{$title}</h1>";

        $gallery = '';
        $num_images = count($image_ids);
        if ($num_images > 0) {
            $gallery .= "<div class='lightgallery gallery-container'>";
            foreach ($image_ids as $image_id) {
                $gallery .= "<div class='gallery-image'>";
                $gallery .= $this->imageUtils()->olzImage(
                    'news',
                    $id,
                    $image_id,
                    128,
                    'gallery[myset]'
                );
                $gallery .= "</div>";
            }
            $gallery .= "</div>";
        }

        if ($format === 'aktuell') {
            $out .= "<p><b>{$teaser}</b><p>{$content}</p><br/><br/>{$gallery}\n";
        } elseif ($format === 'kaderblog') {
            $out .= "<p>{$content}</p><br/><br/>{$gallery}\n";
        } elseif ($format === 'forum') {
            $out .= "<p><b>{$teaser}</b><p>{$content}</p><br/><br/>{$gallery}\n";
        } elseif ($format === 'galerie') {
            $out .= "<p>{$content}</p>{$gallery}\n";
        } elseif ($format === 'video') {
            $youtube_url = $news_entry->getExternalUrl() ?? '';
            $res0 = preg_match("/^https\\:\\/\\/(www\\.)?youtu\\.be\\/([a-zA-Z0-9\\-\\_]{6,})/", $youtube_url, $matches0);
            $res1 = preg_match("/^https\\:\\/\\/(www\\.)?youtube\\.com\\/watch\\?v\\=([a-zA-Z0-9\\-\\_]{6,})/", $youtube_url, $matches1);
            $youtube_match = null;
            if ($res0) {
                $youtube_match = $matches0[2];
            }
            if ($res1) {
                $youtube_match = $matches1[2];
            }

            $out .= "<div class='video-container'>";
            $out .= "<div style='background-image:url({$code_href}assets/icns/movie_dot.svg);background-repeat:repeat-x;margin:0px;padding:0px;height:24px;'></div>\n";
            if ($youtube_match != null) {
                $out .= "<iframe width='560' height='315' src='https://www.youtube.com/embed/{$youtube_match}' frameborder='0' allow='accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture' allowfullscreen></iframe>";
            } else {
                $this->log()->error("Invalid YouTube link (ID:{$id}): {$youtube_url}");
                $out .= "Fehlerhafter YouTube-Link!";
            }
            $out .= "<div style='background-image:url({$code_href}assets/icns/movie_dot.svg);background-repeat:repeat-x;margin:0px;padding:0px;height:24px;'></div>";
            $out .= "</div>";
        } else {
            $out .= "<div class='lightgallery'><p><b>{$teaser}</b><p>{$content}</p></div>\n";
        }

        // Reactions
        $json_id = json_encode($id);
        $linked_reactions = $this->htmlUtils()->getLinkedReactions("{$teaser} {$content}");
        $json_reactions = json_encode($linked_reactions) ?: '[]';
        $out .= "<div id='news-reactions'></div><script>olz.initNewsReactions({$json_id}, {$json_reactions});</script>";

        $out .= "</div>"; // content-middle

        $out .= OlzFooter::render();

        return $out;
    }

    protected function getNewsEntryById(int $id): ?NewsEntry {
        $news_repo = $this->entityManager()->getRepository(NewsEntry::class);
        return $news_repo->findOneBy([
            'id' => $id,
            'deleted_at' => null,
        ]);
    }
}
