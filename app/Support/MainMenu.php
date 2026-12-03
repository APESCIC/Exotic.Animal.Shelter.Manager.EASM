<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Option A top-bar mega-menu tree (role-filtered).
 *
 * @phpstan-type MenuItem array{label: string, hint: string, route: string, active: list<string>, shortcut: ?string, params?: array<string, mixed>}
 * @phpstan-type MenuColumn array{title: string, items: list<MenuItem>}
 * @phpstan-type MenuSection array{key: string, label: string, type: 'link'|'mega', route?: string, active?: list<string>, columns?: list<MenuColumn>}
 */
class MainMenu
{
    /**
     * @return list<MenuSection>
     */
    public function sections(?User $user = null): array
    {
        $user ??= auth()->user();
        $role = $user?->role;

        if ($role === null) {
            return [];
        }

        $sections = [
            [
                'key' => 'home',
                'label' => 'Home',
                'type' => 'link',
                'route' => 'home',
                'active' => ['home'],
            ],
            $this->animals($role),
            $this->husbandry($role),
            $this->medical($role),
            $this->people($role),
            $this->compliance($role),
        ];

        if ($role->canViewReports()) {
            $sections[] = $this->reports();
        }

        if ($role->isAdmin()) {
            $sections[] = $this->admin($role);
        } elseif ($role->canViewFinance()) {
            $sections[] = [
                'key' => 'finance',
                'label' => 'Finance',
                'type' => 'mega',
                'columns' => [
                    [
                        'title' => 'Finance',
                        'items' => [
                            $this->item('Ledger', 'Payments and sponsorships', 'finance.index', ['finance.*', 'payments.*', 'sponsorships.*']),
                        ],
                    ],
                ],
            ];
        }

        return array_values(array_filter($sections, function (array $section): bool {
            if (($section['type'] ?? '') === 'link') {
                return true;
            }

            foreach ($section['columns'] ?? [] as $column) {
                if (($column['items'] ?? []) !== []) {
                    return true;
                }
            }

            return false;
        }));
    }

    /**
     * Flat list of navigable items (for quick links and shortcuts).
     *
     * @return list<MenuItem&array{section: string}>
     */
    public function flatItems(?User $user = null): array
    {
        $items = [];

        foreach ($this->sections($user) as $section) {
            if (($section['type'] ?? '') === 'link') {
                $items[] = [
                    'label' => $section['label'],
                    'hint' => '',
                    'route' => $section['route'],
                    'active' => $section['active'] ?? [$section['route']],
                    'shortcut' => null,
                    'section' => $section['key'],
                ];

                continue;
            }

            foreach ($section['columns'] ?? [] as $column) {
                foreach ($column['items'] as $item) {
                    $items[] = $item + ['section' => $section['key']];
                }
            }
        }

        return $items;
    }

    /**
     * @return MenuSection
     */
    private function animals(UserRole $role): array
    {
        $animals = [];
        $care = [];
        $outside = [];

        $animals[] = $this->item('Find animal', 'Search and filter', 'animals.index', ['animals.index', 'animals.show', 'animals.edit', 'animals.movements.*', 'animals.media.*', 'animals.diary.*', 'documents.*'], 'Alt+Shift+F');

        if ($role->canManageAnimals()) {
            $animals[] = $this->item('Add a new animal', 'Intake form', 'animals.create', ['animals.create'], 'Alt+Shift+N');
        }

        $animals[] = $this->item('Shelter view', 'Photo grid by enclosure', 'animals.shelter', ['animals.shelter'], 'Alt+Shift+V');

        if ($role->canViewActivity()) {
            $animals[] = $this->item('Recently changed', 'Animals edited lately', 'activity', ['activity']);
        }

        if ($role->canRecordObservations()) {
            $care[] = $this->item('Daily observations', 'Sheet by location', 'observations.bulk', ['observations.*'], 'Alt+Shift+O');
        }

        $care[] = $this->item('Enclosures', 'Environment, equipment, QR', 'enclosures.index', ['enclosures.*']);
        $care[] = $this->item('Medication due', 'Today and overdue', 'mobile.index', ['mobile.*']);

        $outside[] = $this->item('Lost and found', 'Reports and notes', 'lost-found.index', ['lost-found.*']);
        $outside[] = $this->item('Animal control', 'Callouts and dispatch', 'animal-control.index', ['animal-control.*']);
        $outside[] = $this->item('Waiting list', 'Surrender and adopt', 'waiting-list.index', ['waiting-list.*']);

        return [
            'key' => 'animals',
            'label' => 'Animals',
            'type' => 'mega',
            'columns' => array_values(array_filter([
                ['title' => 'Animals', 'items' => $animals],
                ['title' => 'Care on the day', 'items' => $care],
                ['title' => 'Outside the shelter', 'items' => $outside],
            ], fn (array $col): bool => $col['items'] !== [])),
        ];
    }

    /**
     * @return MenuSection
     */
    private function husbandry(UserRole $role): array
    {
        $items = [
            $this->item('Mobile tasks', 'Phone care screen', 'mobile.index', ['mobile.*']),
            $this->item('Diary and tasks', 'Due work', 'diary.index', ['diary.*'], 'Alt+Shift+D'),
            $this->item('Enclosures', 'Environment and QR', 'enclosures.index', ['enclosures.*']),
            $this->item('Stock', 'Supplies on hand', 'stock.index', ['stock.*']),
        ];

        if ($role->canRecordObservations()) {
            array_unshift($items, $this->item('Daily observations', 'Sheet by location', 'observations.bulk', ['observations.*'], 'Alt+Shift+O'));
        }

        return [
            'key' => 'husbandry',
            'label' => 'Husbandry',
            'type' => 'mega',
            'columns' => [
                ['title' => 'Husbandry', 'items' => $items],
            ],
        ];
    }

    /**
     * @return MenuSection
     */
    private function medical(UserRole $role): array
    {
        $items = [
            $this->item('Medication due', 'Today and overdue on mobile', 'mobile.index', ['mobile.*', 'medical.*']),
        ];

        if ($role->canManageMedical()) {
            $items[] = $this->item('Find animal', 'Open a record to add medical', 'animals.index', ['animals.index', 'animals.show', 'animals.medical.*', 'medical.*']);
        }

        return [
            'key' => 'medical',
            'label' => 'Medical',
            'type' => 'mega',
            'columns' => [
                ['title' => 'Medical', 'items' => $items],
            ],
        ];
    }

    /**
     * @return MenuSection
     */
    private function people(UserRole $role): array
    {
        $items = [
            $this->item('People', 'Contacts and adopters', 'people.index', ['people.*'], 'Alt+Shift+P'),
            $this->item('Applications', 'Adoption applications', 'applications.index', ['applications.*']),
            $this->item('Waiting list', 'Surrender and adopt', 'waiting-list.index', ['waiting-list.*']),
        ];

        return [
            'key' => 'people',
            'label' => 'People',
            'type' => 'mega',
            'columns' => [
                ['title' => 'People', 'items' => $items],
            ],
        ];
    }

    /**
     * @return MenuSection
     */
    private function compliance(UserRole $role): array
    {
        $items = [];

        if ($role->canViewCompliance()) {
            $items[] = $this->item('CITES register', 'Certificates and annex', 'compliance.cites.index', ['compliance.cites.*'], 'Alt+Shift+C');
        }

        $items[] = $this->item('DWA licences', 'Dangerous wild animals', 'compliance.dwa.index', ['compliance.dwa.*']);

        return [
            'key' => 'compliance',
            'label' => 'Compliance',
            'type' => 'mega',
            'columns' => [
                ['title' => 'Compliance', 'items' => $items],
            ],
        ];
    }

    /**
     * @return MenuSection
     */
    private function reports(): array
    {
        return [
            'key' => 'reports',
            'label' => 'Reports',
            'type' => 'mega',
            'columns' => [
                [
                    'title' => 'Reports',
                    'items' => [
                        $this->item('Reports home', 'Occupancy, intake and timeline', 'reports.index', ['reports.*']),
                        $this->item('Occupancy', 'On a chosen date', 'reports.occupancy', ['reports.occupancy*']),
                        $this->item('Intake and outcome', 'Over a date range', 'reports.intake-outcome', ['reports.intake-outcome*']),
                        $this->item('Care-stay timeline', 'Stays in care', 'reports.timeline', ['reports.timeline*']),
                    ],
                ],
            ],
        ];
    }

    /**
     * @return MenuSection
     */
    private function admin(UserRole $role): array
    {
        $columns = [];

        if ($role->canViewFinance()) {
            $columns[] = [
                'title' => 'Finance',
                'items' => [
                    $this->item('Ledger', 'Payments and sponsorships', 'finance.index', ['finance.*', 'payments.*', 'sponsorships.*']),
                ],
            ];
        }

        if ($role->isAdmin()) {
            $columns[] = [
                'title' => 'Administration',
                'items' => [
                    $this->item('Administration', 'Shelter overview', 'admin.dashboard', ['admin.dashboard']),
                    $this->item('Users', 'Accounts and roles', 'admin.users.index', ['admin.users.*']),
                    $this->item('Settings', 'Organisation and locale', 'admin.settings.edit', ['admin.settings.*']),
                    $this->item('Lookups', 'Species, breeds and lists', 'admin.lookups.index', ['admin.lookups.*']),
                    $this->item('Observation types', 'Sheet columns', 'admin.observation-types.index', ['admin.observation-types.*']),
                    $this->item('Custom fields', 'Extra animal and person fields', 'admin.custom-fields.index', ['admin.custom-fields.*']),
                    $this->item('Document templates', 'Letters and forms', 'admin.document-templates.index', ['admin.document-templates.*']),
                    $this->item('Partner feed', 'Publishing', 'admin.publishing.edit', ['admin.publishing.*']),
                    $this->item('Import animals', 'CSV from ASM or similar', 'admin.import.animals.create', ['admin.import.animals.*']),
                    $this->item('Import people', 'CSV from ASM or similar', 'admin.import.people.create', ['admin.import.people.*']),
                    $this->item('Backups', 'Download and restore', 'admin.backups.index', ['admin.backups.*']),
                    $this->item('Update', 'Install a new version', 'admin.update.index', ['admin.update.*']),
                ],
            ];
            $columns[] = [
                'title' => 'Public site',
                'items' => [
                    $this->item('Adoptable animals', 'Public listing', 'public.adopt.index', ['public.adopt.*']),
                    $this->item('Public applications', 'Apply to adopt', 'public.apply.index', ['public.apply.*']),
                ],
            ];
        }

        return [
            'key' => 'admin',
            'label' => 'Admin',
            'type' => 'mega',
            'columns' => $columns,
        ];
    }

    /**
     * @param  list<string>  $active
     * @return MenuItem
     */
    private function item(string $label, string $hint, string $route, array $active, ?string $shortcut = null): array
    {
        return [
            'label' => $label,
            'hint' => $hint,
            'route' => $route,
            'active' => $active,
            'shortcut' => $shortcut,
        ];
    }
}
