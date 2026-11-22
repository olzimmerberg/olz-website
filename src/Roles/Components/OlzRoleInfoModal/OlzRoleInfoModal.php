<?php

namespace Olz\Roles\Components\OlzRoleInfoModal;

use Olz\Common\Components\OlzComponent;
use Olz\Common\Components\OlzEmbedInterface;
use Olz\Entity\Roles\Role;
use Olz\Users\Components\OlzUserInfoModal\OlzUserInfoModal;

/**
 * @phpstan-type Args array{
 *   role?: Role,
 *   username?: string,
 *   mode?: string,
 *   text?: ?non-empty-string,
 * }
 *
 * @extends OlzComponent<Args>
 *
 * @implements OlzEmbedInterface<Args>
 */
class OlzRoleInfoModal extends OlzComponent implements OlzEmbedInterface {
    public function getHtml(mixed $args): string {
        $role_repo = $this->entityManager()->getRepository(Role::class);
        $role = $args['role'] ?? $role_repo->findActiveByUsername($args['username'] ?? '') ?? null;
        if (!$role) {
            $username = $args['username'] ?? '';
            throw new \InvalidArgumentException("Ressort nicht gefunden: {$username}");
        }
        $mode = $args['mode'] ?? 'name';
        $text = $args['text'] ?? $role->getName();
        $role_id = intval($role->getId());
        $link_html = <<<ZZZZZZZZZZ
            <a
                href='#'
                onclick='return olz.initOlzRoleInfoModal({$role_id})'
                class='linkrole'
            >
                {$text}
            </a>
            ZZZZZZZZZZ;
        if ($mode === 'assignees') {
            $assignees_html = '';
            foreach ([...$role->getUsers()] as $assignee) {
                $assignees_html .= "<div class='assignee'>";
                $assignees_html .= OlzUserInfoModal::render([
                    'user' => $assignee,
                    'mode' => 'name_picture',
                ]);
                $assignees_html .= '</div>';
            }
            if ($assignees_html === '') {
                $assignees_html = '<p><i>Keine Ressort-Verantwortlichen</i></p>';
            } else {
                $assignees_html = "<div class='role-assignees'>{$assignees_html}</div>";
            }
            return "<div class='olz-role-info-modal'><h3>{$link_html}</h3>{$assignees_html}</div>";
        }
        return $link_html;
    }

    /** @return Args */
    public function parseEmbed(string $args): array {
        return [
            'username' => $args,
            'mode' => 'assignees',
        ];
    }
}
