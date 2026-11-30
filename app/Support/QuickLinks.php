<?php

namespace App\Support;

use App\Models\User;

/**
 * Per-user quick links under the Option A top bar.
 */
class QuickLinks
{
    /**
     * Default route names for users who have never customised the strip.
     *
     * @var list<string>
     */
    public const DEFAULTS = [
        'animals.index',
        'diary.index',
        'mobile.index',
        'enclosures.index',
        'people.index',
    ];

    public function __construct(
        private MainMenu $menu,
    ) {}

    /**
     * @return list<array{label: string, route: string, url: string}>
     */
    public function forUser(User $user): array
    {
        $allowed = $this->allowedMap($user);
        $routes = $user->quick_links;

        if (! is_array($routes)) {
            $routes = self::DEFAULTS;
        }

        $links = [];
        foreach ($routes as $route) {
            if (! is_string($route) || ! isset($allowed[$route])) {
                continue;
            }
            $links[] = [
                'label' => $allowed[$route]['label'],
                'route' => $route,
                'url' => route($route),
            ];
        }

        return $links;
    }

    /**
     * Routes the user may add to their strip (from MainMenu).
     *
     * @return array<string, array{label: string, route: string}>
     */
    public function allowedMap(User $user): array
    {
        $map = [];

        foreach ($this->menu->flatItems($user) as $item) {
            $route = $item['route'];
            if (isset($map[$route])) {
                continue;
            }
            $map[$route] = [
                'label' => $item['label'],
                'route' => $route,
            ];
        }

        return $map;
    }

    /**
     * @param  list<mixed>  $routes
     * @return list<string>
     */
    public function sanitize(User $user, array $routes): array
    {
        $allowed = $this->allowedMap($user);
        $clean = [];

        foreach ($routes as $route) {
            if (! is_string($route) || ! isset($allowed[$route])) {
                continue;
            }
            if (in_array($route, $clean, true)) {
                continue;
            }
            $clean[] = $route;
        }

        return array_values($clean);
    }
}
