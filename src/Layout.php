<?php

declare(strict_types=1);

namespace WkStats;

/**
 * Data for the page frame: navigation, design, warnings and the login box / chat summary in the sidebar.
 * Used by templates/layout.html.twig.
 */
final readonly class Layout
{
    /** Selectable designs; the index is what userData.u_style stores: [html data-theme value (style/site.css), name in the profile form] */
    public const DESIGNS = [['blue', 'Blau'], ['gray', 'Grau'], ['green', 'Grün'], ['orange', 'Orange'], ['pink', 'Pink'], ['red', 'Rot']];

    public function __construct(private App $app)
    {
    }

    /**
     * Everything layout.html.twig needs.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $user = $this->app->user();
        return [
            'user' => $user,
            'style' => (self::DESIGNS[$user['style'] ?? 0] ?? self::DESIGNS[0])[0],
            'counting' => $this->app->counting,
            'hasLogins' => $user === null || $this->hasLogins($user['id']),
            'stats' => $user === null ? null : $this->app->chatStats->summary($user['id']),
            // For the forms of routes with login: true (checked in web/index.php)
            'csrfToken' => $user !== null ? $this->app->session()->csrfToken() : null,
        ];
    }

    /** Has the chat's counting script reported at least one login? (Otherwise the welcome hint is shown.) */
    private function hasLogins(int $userId): bool
    {
        return $this->app->db->exists('SELECT 1 FROM `logins` WHERE `l_u_id` = ? LIMIT 1', [$userId]);
    }
}
