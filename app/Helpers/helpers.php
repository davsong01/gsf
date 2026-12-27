<?php

use App\Models\Award;
use App\Models\AwardSetting;
use App\Models\Chapter;
use App\Models\ConferenceEdition;
use App\Models\Field;
use App\Models\GeneralSetting;
use App\Models\StakeholderReport;
use App\Models\StakeholderRole;
use App\Models\StakeholderSetting;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

if (!function_exists('getRegistrationUserLevel')) {
    function getRegistrationUserLevel(
        string|array $levels,
        $edition,
        $user = null,
        ?string $registrationStatus = null
    ): bool {
        $user = $user ?? auth()->user();

        if (!$user || !$edition) {
            return false;
        }

        // Normalize to array
        $levels = is_array($levels) ? $levels : [$levels];

        $query = Transaction::query()
            ->where('conference_edition_id', $edition->id)
            ->where('user_id', $user->id)
            ->whereIn('level', $levels);

        if ($registrationStatus) {
            $query->where('registration_status', $registrationStatus);
        }

        return $query->exists();
    }
}

if (!function_exists('getRegistrationUserType')) {
    function getRegistrationUserType(
        string|array $types,
        $edition,
        $user = null,
        ?string $registrationStatus = null
    ): bool {
        $user = $user ?? auth()->user();

        if (!$user || !$edition) {
            return false;
        }

        // Normalize to array
        $types = is_array($types) ? $types : [$types];

        $query = Transaction::query()
            ->where('conference_edition_id', $edition->id)
            ->where('user_id', $user->id)
            ->whereIn('registration_user_type', $types);

        if ($registrationStatus) {
            $query->where('registration_status', $registrationStatus);
        }

        return $query->exists();
    }
}

if (!function_exists('rootPermissions')) {
    function rootPermissions()
    {
        $menus = [
            [
                'id' => 200,
                'slug' => 'blog.index',
                'name' => 'Posts',
                'icon' => 'fa fa-newspaper-o',
                'children' => [
                    ['id' => 201, 'slug' => 'admin.blog.posts.index', 'name' => 'All Posts'],
                    ['id' => 202, 'slug' => 'admin.blog.posts.create', 'name' => 'New Post'],
                    ['id' => 207, 'slug' => 'admin.blog.posts.index', 'name' => 'Programs & Events', 'route' => 'admin.events.posts.index'],
                    ['id' => 208, 'slug' => 'admin.blog.posts.create', 'name' => 'New Event', 'route' => 'admin.events.posts.create'],
                    ['id' => 203, 'slug' => 'admin.blog.categories.index', 'name' => 'Categories'],
                    ['id' => 206, 'slug' => 'blog.tags', 'name' => 'Tags', 'route' => 'admin.blog.tags.index'],
                    ['id' => 204, 'slug' => 'blog.comments', 'name' => 'Comments', 'route' => 'admin.blog.comments.index'],
                    ['id' => 205, 'slug' => 'blog.settings', 'name' => 'Settings', 'route' => 'admin.blog.settings.index'],
                ],
            ],
            [
                'id' => 30,
                'slug' => 'conference.management',
                'name' => 'Conference Mgt',
                'icon' => 'fa fa-desktop',
                'children' => [
                    [
                        'id' => 31,
                        'slug' => 'ministry.index',
                        'name' => 'Ministries',
                    ],
                    [
                        'id' => 32,
                        'slug' => 'paymentproviders.index',
                        'name' => 'Payment Providers',
                    ],
                    [
                        'id' => 33,
                        'slug' => 'conference_speakers.index',
                        'name' => 'Conference Speakers',
                    ],
                    [
                        'id' => 34,
                        'slug' => 'conference_faqs.index',
                        'name' => 'Conference FAQs',
                    ],
                    [
                        'id' => 35,
                        'slug' => 'conferencemanagement.index',
                        'name' => 'Conferences',
                    ],
                ],
            ],
            [
                'id' => 1,
                'slug' => 'stakeholder*',
                'name' => 'Digital Portal Mgt',
                'icon' => 'fa fa-calendar',
                'children' => [
                    [
                        'id' => 2,
                        'slug' => 'stakeholderreports.index',
                        'name' => 'Reports',
                        'icon' => 'fa fa-file-text-o',
                        'children' => [
                            [
                                'id' => 3,
                                'slug' => 'stakeholderreports.index',
                                'name' => 'Monthly Reports'
                            ],
                            [
                                'id' => 4,
                                'slug' => 'reports.analytics',
                                'name' => 'Reports Analytics'
                            ]
                        ]
                    ],
                    [
                        'id' => 2,
                        'slug' => 'awards.etf',
                        'name' => 'Education Awards',
                        'icon' => 'fa fa-trophy',
                        'children' => [
                            [
                                'id' => 21,
                                'slug' => 'award.etf',
                                'name' => 'Education Trust Fund (ETF)',
                                'icon' => 'fa fa-book'
                            ],
                            [
                                'id' => 22,
                                'slug' => 'award.go',
                                'name' => 'GO’s Excellence Beneficiary Award',
                                'icon' => 'fa fa-star'
                            ],
                        ]
                    ],
                    [
                        'id' => 28,
                        'slug' => 'award-operations',
                        'name' => 'Award Operations',
                        'icon' => 'fa fa-trophy',
                        'children' => [
                            [
                                'id' => 29,
                                'slug' => 'shortlist.index',
                                'name' => 'Award Shortlist Stages'
                            ],
                            [
                                'id' => 30,
                                'slug' => 'award.settings',
                                'name' => 'Award Settings'
                            ]
                        ]
                    ],
                    [
                        'id' => 24,
                        'slug' => 'stakeholderappraisals.index',
                        'name' => 'Appraisal',
                        'icon' => 'fa fa-clipboard',
                    ],
                    [
                        'id' => 25,
                        'slug' => 'campaigns.index',
                        'name' => 'Campaigns',
                        'icon' => 'fa fa-bullhorn',
                        'route' => 'campaigns.index',
                        'menu_order' => 4,
                    ],
                    [
                        'id' => 260,
                        'slug' => 'nominations.index',
                        'name' => 'Nominations',
                        'icon' => 'fa fa-check-square-o',
                        'route' => 'nominations.index',
                        'menu_order' => 5,
                    ],
                    [
                        'id' => 4,
                        'slug' => 'report-structure',
                        'name' => 'Form Structure',
                        'icon' => 'fa fa-sitemap',
                        'children' => [
                            [
                                'id' => 5,
                                'slug' => 'stakeholderreportsection.index',
                                'name' => 'Sections'
                            ],
                            [
                                'id' => 6,
                                'slug' => 'stakeholderreportsubsection.index',
                                'name' => 'Sub Sections'
                            ],
                            [
                                'id' => 7,
                                'slug' => 'stakeholder.questions.index',
                                'name' => 'Items'
                            ]
                        ]
                    ],
                    [
                        'id' => 8,
                        'slug' => 'access-control',
                        'name' => 'Access Control',
                        'icon' => 'fa fa-lock',
                        'children' => [
                            [
                                'id' => 9,
                                'slug' => 'stakeholderroles.index',
                                'name' => 'Roles'
                            ],
                            [
                                'id' => 10,
                                'slug' => 'stakeholderpermissions.index',
                                'name' => 'Permissions'
                            ],
                            [
                                'id' => 11,
                                'slug' => 'designation.index',
                                'name' => 'Designations'
                            ],
                            [
                                'id' => 12,
                                'slug' => 'stakeholderpersonnel.index',
                                'name' => 'Stakeholders'
                            ],
                            [
                                'id' => 90,
                                'slug' => 'stakeholdersetting.index',
                                'name' => 'Settings'
                            ]
                        ]
                    ]
                ]
            ],
            [
                'id' => 13,
                'slug' => 'nec.index',
                'name' => 'NEC Management',
                'icon' => 'fa fa-user-circle-o'
            ],
            [
                'id' => 14,
                'slug' => 'archive.nec.index',
                'name' => 'Archive NEC Members',
                'icon' => 'fa fa-archive'
            ],
            [
                'id' => 15,
                'slug' => 'users.index',
                'name' => 'Users',
                'icon' => 'fa fa-user',
                'children' => [
                    [
                        'id' => 150,
                        'slug' => 'users.index',
                        'name' => 'Community Users',
                    ],
                    [
                        'id' => 151,
                        'slug' => 'users.extraction.index',
                        'name' => 'Users Extraction',
                        'route' => 'users.extraction.index',
                    ],
                    [
                        'id' => 17,
                        'slug' => 'listing-pending',
                        'name' => 'Pending Listing',
                    ],
                    [
                        'id' => 18,
                        'slug' => 'users.trashed',
                        'name' => 'Trashed Users',
                    ],
                ],
            ],
            [
                'id' => 16,
                'slug' => 'officials.index',
                'name' => 'Officials',
                'icon' => 'fa fa-users'
            ],
            [
                'id' => 91,
                'slug' => 'system-logs',
                'name' => 'System Logs',
                'icon' => 'fa fa-exclamation-triangle',
                'children' => [
                    [
                        'id' => 92,
                        'slug' => 'errors.index',
                        'name' => 'Database Logs',
                    ],
                    [
                        'id' => 93,
                        'slug' => 'error-files.index',
                        'name' => 'Error Log Files',
                    ],
                ],
            ],
            [
                'id' => 20,
                'slug' => 'donations.all',
                'name' => 'Donations',
                'icon' => 'fa fa-money'
            ],
            [
                'id' => 21,
                'slug' => 'fields.index',
                'name' => 'Fields',
                'icon' => 'fa fa-globe'
            ],
            [
                'id' => 22,
                'slug' => 'zones.index',
                'name' => 'Zones',
                'icon' => 'fa fa-flag'
            ],
            [
                'id' => 23,
                'slug' => 'chapters.index',
                'name' => 'Chapters',
                'icon' => 'fa fa-thumb-tack'
            ],
            [
                'id' => 24,
                'slug' => 'useremails.index',
                'name' => 'Emails',
                'icon' => 'fa fa-envelope'
            ],
            [
                'id' => 25,
                'slug' => 'criticalEmail.index',
                'name' => 'Logged Emails',
                'icon' => 'fa fa-envelope'
            ],
            [
                'id' => 26,
                'slug' => 'general-settings.edit',
                'name' => 'General Settings',
                'icon' => 'fa fa-cog'
            ],
            [
                'id' => 27,
                'slug' => 'enquiries-menu',
                'name' => 'Enquiries',
                'icon' => 'fa fa-envelope-o',
                'children' => [
                    [
                        'id' => 270,
                        'slug' => 'enquiries.index',
                        'name' => 'Contact Enquiries',
                    ],
                    [
                        'id' => 271,
                        'slug' => 'enquiries.volunteers.index',
                        'name' => 'Conference Volunteers',
                    ],
                ],
            ],
        ];

        $menuOrderMap = [
            'conference.management' => 1,
            'ministry.index' => 1,
            'paymentproviders.index' => 2,
            'conference_speakers.index' => 3,
            'conference_faqs.index' => 4,
            'conferencemanagement.index' => 5,
            'stakeholder*' => 2,
            'stakeholderreports.index' => 1,
            'reports.analytics' => 2,
            'awards.etf' => 2,
            'award.etf' => 1,
            'award.go' => 2,
            'shortlist.index' => 3,
            'award.settings' => 4,
            'award-operations' => 3,
            'stakeholderappraisals.index' => 3,
            'campaigns.index' => 4,
            'nominations.index' => 5,
            'report-structure' => 6,
            'stakeholderreportsection.index' => 1,
            'stakeholderreportsubsection.index' => 2,
            'stakeholder.questions.index' => 3,
            'access-control' => 7,
            'stakeholderroles.index' => 1,
            'stakeholderpermissions.index' => 2,
            'designation.index' => 3,
            'stakeholderpersonnel.index' => 4,
            'stakeholdersetting.index' => 5,
            'nec.index' => 3,
            'archive.nec.index' => 4,
            'users.index' => 5,
            'officials.index' => 6,
            'system-logs' => 7,
            'errors.index' => 1,
            'error-files.index' => 2,
            'listing-pending' => 8,
            'users.trashed' => 9,
            'donations.all' => 11,
            'fields.index' => 12,
            'zones.index' => 13,
            'chapters.index' => 14,
            'useremails.index' => 15,
            'criticalEmail.index' => 16,
            'enquiries-menu' => 17,
            'enquiries.index' => 1,
            'enquiries.volunteers.index' => 2,
            'general-settings.edit' => 18,
        ];

        $decorateMenu = function (array $menu) use (&$decorateMenu, $menuOrderMap): array {
            if (isset($menuOrderMap[$menu['slug'] ?? ''])) {
                $menu['menu_order'] = $menuOrderMap[$menu['slug']];
            }

            if (!empty($menu['children']) && is_array($menu['children'])) {
                $menu['children'] = array_map($decorateMenu, $menu['children']);
                usort($menu['children'], function (array $left, array $right) {
                    return ($left['menu_order'] ?? 0) <=> ($right['menu_order'] ?? 0);
                });
            }

            return $menu;
        };

        $menus = array_map($decorateMenu, $menus);

        return collect($menus);
    }
}

if (!function_exists('flattenPermissionTree')) {
    function flattenPermissionTree(array $menus): array
    {
        $slugs = [];

        foreach ($menus as $menu) {
            if (!empty($menu['slug'])) {
                $slugs[] = $menu['slug'];
            }

            if (!empty($menu['children']) && is_array($menu['children'])) {
                $slugs = array_merge($slugs, flattenPermissionTree($menu['children']));
            }
        }

        return array_values(array_unique($slugs));
    }
}

if (!function_exists('menuNodeVisible')) {
    function menuNodeVisible(array $menu, array $userPermissions): bool
    {
        if (($menu['slug'] ?? '') === 'campaigns.index'
            && in_array('stakeholder.questions.index', $userPermissions, true)) {
            return true;
        }

        if (in_array($menu['slug'] ?? '', $userPermissions, true)) {
            return true;
        }

        foreach ($menu['children'] ?? [] as $child) {
            if (menuNodeVisible($child, $userPermissions)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('menuNodeActive')) {
    function menuNodeActive(array $menu): bool
    {
        $currentRoute = request()->route()?->getName();
        $slug = $menu['slug'] ?? null;

        if ($currentRoute && (($menu['route'] ?? null) === $currentRoute || ($slug && Str::is($slug, $currentRoute)))) {
            return true;
        }

        foreach ($menu['children'] ?? [] as $child) {
            if (menuNodeActive($child)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('menuNodeHref')) {
    function menuNodeHref(array $menu): string
    {
        if (!empty($menu['route'])) {
            return route($menu['route'], $menu['params'] ?? []);
        }

        $slug = $menu['slug'] ?? '';

        if ($slug !== '' && Route::has($slug)) {
            return route($slug);
        }

        return '#';
    }
}

if (!function_exists('renderMenuIcon')) {
    function renderMenuIcon(array $menu, string $fallback = 'fa fa-angle-right'): string
    {
        $icon = $menu['icon'] ?? $fallback;

        return '<i class="' . e($icon) . '"></i>';
    }
}

if (!function_exists('avatarInitials')) {
    function avatarInitials(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return 'NA';
        }

        $parts = preg_split('/\s+/', $name);
        $initials = '';

        foreach (array_filter($parts) as $part) {
            if (mb_strtolower(preg_replace('/^[\p{P}]+|[\p{P}]+$/u', '', $part)) === 'pastor') {
                continue;
            }
            $initials .= strtoupper(Str::substr($part, 0, 1));

            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'NA';
    }
}

if (!function_exists('renderAvatar')) {
    function renderAvatar($user, int $size = 40, string $class = ''): string
    {
        $name = data_get($user, 'name') ?? data_get($user, 'full_name') ?? data_get($user, 'email');
        $avatar = data_get($user, 'avatar') ?: data_get($user, 'passport');

        if (!empty($avatar)) {
            return '<img class="' . e($class) . '" src="' . e(asset($avatar)) . '" alt="' . e((string) $name) . '" height="' . e((string) $size) . '" width="' . e((string) $size) . '" style="width:' . e((string) $size) . 'px;height:' . e((string) $size) . 'px;display:block;flex:0 0 auto;border-radius:50%;object-fit:cover;aspect-ratio:1 / 1;overflow:hidden;">';
        }

        $initials = avatarInitials($name);
        $fontSize = max(12, (int) round($size * 0.38));

        return '<div class="' . e(trim('avatar-initials ' . $class)) . '" style="width:' . e((string) $size) . 'px;height:' . e((string) $size) . 'px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;overflow:hidden;background:linear-gradient(135deg,#163d6b,#1f6f8b);color:#fff;font-weight:700;font-size:' . e((string) $fontSize) . 'px;line-height:1;">' . e($initials) . '</div>';
    }
}

if (!function_exists('renderMenuTree')) {
    function renderMenuTree($menus = null, $userPermissions = null): string
    {
        $menus = $menus ?? rootPermissions()->toArray();
        $userPermissions = $userPermissions ?? (auth()->user()->permissions ?? []);
        $menus = collect($menus)->sortBy(fn ($menu) => $menu['menu_order'] ?? 0)->values()->all();

        $html = '';

        foreach ($menus as $menu) {
            if (!menuNodeVisible($menu, $userPermissions)) {
                continue;
            }

            $hasChildren = !empty($menu['children']) && is_array($menu['children']);
            $isActive = menuNodeActive($menu);
            if ($hasChildren) {
                $html .= '<li class="nav-item has-sub ' . ($isActive ? 'open is_shown' : '') . '">';
                $html .= '<a href="#">' . renderMenuIcon($menu, 'fa fa-circle') . '<span class="menu-title">' . e($menu['name'] ?? '') . '</span></a>';
                $html .= '<ul class="menu-content">';
                $children = collect($menu['children'])->sortBy(fn ($child) => $child['menu_order'] ?? 0)->values()->all();
                $html .= renderMenuTree($children, $userPermissions);
                $html .= '</ul>';
                $html .= '</li>';
            } else {
                $html .= '<li class="nav-item ' . ($isActive ? 'active' : '') . '">';
                $html .= '<a href="' . e(menuNodeHref($menu)) . '">' . renderMenuIcon($menu, 'fa fa-angle-right') . '<span class="menu-item">' . e($menu['name'] ?? '') . '</span></a>';
                $html .= '</li>';
            }
        }

        return $html;
    }
}

if (!function_exists('rootActionPermissions')) {
    function rootActionPermissions()
    {
        return collect([
            [
                'id' => 1260, 'slug' => 'nominations-view', 'name' => 'View Nomination Results',
                'parent_slug' => 'nominations.index',
                'description' => 'See nomination totals and who nominated whom.',
            ],
            [
                'id' => 1261, 'slug' => 'nominations-manage', 'name' => 'Manage Nominations',
                'parent_slug' => 'nominations.index',
                'description' => 'Create and edit editions, schedules, campaign audiences and offices.',
            ],

            [
                'id' => 1001,
                'slug' => 'awards.archive-submission',
                'name' => 'Archive Submission',
                'parent_slug' => 'awards.etf',
                'description' => 'Can archive active award submissions so they no longer appear in current award operations.'
            ],
            [
                'id' => 1002,
                'slug' => 'awards.delete-submission',
                'name' => 'Delete Submission',
                'parent_slug' => 'awards.etf',
                'description' => 'Can delete award submissions and their submitted entry data.'
            ],
            [
                'id' => 1003,
                'slug' => 'awards.adjust-approval-status',
                'name' => 'Adjust Approval Status',
                'parent_slug' => 'awards.etf',
                'description' => 'Can manually change chapter, zone, field, or national approval status on award submissions.'
            ],
            [
                'id' => 1101,
                'slug' => 'blog.view',
                'name' => 'View Blog Workspace',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can access the blog workspace and view posts.'
            ],
            [
                'id' => 1102,
                'slug' => 'blog.create',
                'name' => 'Create Blog Posts',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can create articles and video posts.'
            ],
            [
                'id' => 1103,
                'slug' => 'blog.manage-own',
                'name' => 'Manage Own Blog Posts',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can edit and submit posts they authored.'
            ],
            [
                'id' => 1104,
                'slug' => 'blog.edit',
                'name' => 'Edit Any Blog Post',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can edit posts authored by other users.'
            ],
            [
                'id' => 1105,
                'slug' => 'blog.review',
                'name' => 'Review Blog Posts',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can move submitted posts into review.'
            ],
            [
                'id' => 1106,
                'slug' => 'blog.publish',
                'name' => 'Publish Blog Posts',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can publish or schedule blog posts.'
            ],
            [
                'id' => 1107,
                'slug' => 'blog.archive',
                'name' => 'Archive Blog Posts',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can archive published or outdated posts.'
            ],
            [
                'id' => 1108,
                'slug' => 'blog.categories',
                'name' => 'Manage Blog Categories',
                'parent_slug' => 'admin.blog.categories.index',
                'description' => 'Can create and delete blog categories.'
            ],
            [
                'id' => 1109,
                'slug' => 'blog.comments',
                'name' => 'Moderate Blog Comments',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can moderate comments on blog posts.'
            ],
            [
                'id' => 1110,
                'slug' => 'make_post_featured',
                'name' => 'Feature Blog Posts',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can choose which published posts appear as featured stories on the public news page.'
            ],
            [
                'id' => 1111,
                'slug' => 'blog.settings',
                'name' => 'Manage Blog Settings',
                'parent_slug' => 'blog.index',
                'description' => 'Can access and update blog module settings.'
            ],
            [
                'id' => 1112,
                'slug' => 'blog.comments.clear-all',
                'name' => 'Clear All Blog Comments',
                'parent_slug' => 'blog.comments',
                'description' => 'Can permanently delete every blog comment.'
            ],
            [
                'id' => 1113,
                'slug' => 'blog.tags',
                'name' => 'Manage Blog Tags',
                'parent_slug' => 'admin.blog.posts.index',
                'description' => 'Can create and remove blog tags.'
            ],
        ]);
    }
}

if (!function_exists('userHasPermission')) {
    function userHasPermission(string $permission, $user = null): bool
    {
        if (!$user) {
            $isStakeholderImpersonation = session('impersonator_guard') === 'stakeholder'
                || session('switchuser_guard') === 'stakeholder';

            $user = $isStakeholderImpersonation
                ? auth()->guard('stakeholder')->user()
                : (auth()->user()
                    ?? auth()->guard('web')->user()
                    ?? auth()->guard('stakeholder')->user());
        }

        if (!$user) {
            return false;
        }

        return in_array($permission, $user->permissions ?? [], true);
    }
}

if (!function_exists('appraisalInstructionProfile')) {
    function appraisalInstructionProfile(?string $stakeholderKey = null): array
    {
        $key = Str::of((string) $stakeholderKey)
            ->lower()
            ->trim()
            ->replace([' ', '_'], '-')
            ->toString();

        $profiles = [
            'field-pastor' => [
                'title' => 'Field Pastors',
                'purpose' => "This appraisal is designed to assess the performance, commitment, leadership effectiveness, pastoral oversight, and developmental needs of Field Pastors within GOFAMINT Students' Fellowship.",
                'instruction' => 'Please respond objectively. Where applicable, tick the most appropriate rating and provide comments and recommendations.',
                'rating_scale' => '5 = Excellent | 4 = Very Good | 3 = Good | 2 = Fair | 1 = Poor',
            ],
            'zonal-pastor' => [
                'title' => 'Zonal Pastors and Assistant Zonal Pastors',
                'purpose' => "This appraisal is designed to assess the effectiveness of Zonal Pastors and Assistant Zonal Pastors in spiritual supervision, coordination, leadership development, reporting, and growth of GOFAMINT Students' Fellowship within their zones.",
                'instruction' => 'Please respond objectively. Where applicable, tick the most appropriate rating and provide comments or recommendations.',
                'rating_scale' => '5 = Excellent | 4 = Very Good | 3 = Good | 2 = Fair | 1 = Poor',
            ],
            'national-officer' => [
                'title' => 'National Officers',
                'purpose' => "This appraisal is designed to assess the leadership performance, administrative effectiveness, accountability, teamwork, and contribution of National Officers to the growth and development of GOFAMINT Students' Fellowship.",
                'instruction' => 'Please respond objectively. Where applicable, tick [√] the most appropriate rating and provide comments or recommendations.',
                'rating_scale' => '5 = Excellent | 4 = Very Good | 3 = Good | 2 = Fair | 1 = Poor',
            ],
            'national-president' => [
                'title' => 'National President Review',
                'purpose' => 'This official-use section is completed by the National President to document strengths, concerns, and recommendations for the National Officer being reviewed.',
                'instruction' => 'Please respond objectively and provide clear observations, recommendations, and areas for improvement.',
                'rating_scale' => '5 = Excellent | 4 = Very Good | 3 = Good | 2 = Fair | 1 = Poor',
            ],
        ];

        return $profiles[$key] ?? [];
    }
}

// work on this later
// if (!function_exists('renderMenu')) {
//     function renderMenu($menus = null, $userPermissions = null)
//     {
//         // Load menu structure if not provided
//         if ($menus === null) {
//             $menus = rootPermissions()->toArray();
//         }

//         // Load user permissions if not provided
//         if ($userPermissions === null) {
//             $userPermissions = auth()->user()->permissions ?? [];
//         }

//         foreach ($menus as $menu) {

//             $hasChildren = isset($menu['children']) && count($menu['children']) > 0;

//             // Determine if parent should be shown
//             $showParent = $hasChildren
//                 ? collect($menu['children'])->pluck('slug')->intersect($userPermissions)->isNotEmpty()
//                 : in_array($menu['slug'], $userPermissions);

//             if (!$showParent) continue;

//             // Assign proper classes and icons per menu
//             $icon = $menu['icon'] ?? 'fa fa-circle';
//             $liClass = $hasChildren ? 'nav-item has-sub is_shown' : 'nav-item';
//            $activeClass = $hasChildren
//     ? (collect($menu['children'])->pluck('slug')->intersect($userPermissions)->isNotEmpty() ? 'open' : '')
//     : (Request::is(str_replace('.', '*', $menu['slug']).'*') ? 'active' : '');

//             // Parent menu with children
//             if ($hasChildren) {
//                 echo '<li class="'.$liClass.' '.$activeClass.'">';
//                 echo '<a href="#"><i class="'.$icon.'"></i> <span class="menu-title">'.$menu['name'].'</span></a>';
//                 echo '<ul class="menu-content">';
//                 renderMenu($menu['children'], $userPermissions); // recursion
//                 echo '</ul>';
//                 echo '</li>';
//             } else {
//                 // Single item
//                 echo '<li class="'.$liClass.' '.$activeClass.'">';
//                 echo '<a href="'.route($menu['slug']).'"><i class="bx bx-right-arrow-alt"></i> <span class="menu-item">'.$menu['name'].'</span></a>';
//                 echo '</li>';
//             }
//         }
//     }
// }

if (!function_exists('coursesOfStudy')) {
    function coursesOfStudy()
    {
        $courses =
        [
            // Business, Management & Law
            'Accounting',
            'Banking & Finance',
            'Business Administration',
            'Business Education',
            'Chartered Institute of Bankers of Nigeria (CIBN) Pathway',
            'Legal Studies / Law',
            'Marketing',
            'Insurance',
            'Taxation',
            'Office Technology & Management',
            'Public Administration',
            'International Relations',

            // Humanities & Social Sciences
            'Adult Education',
            'Anthropology',
            'Archaeology',
            'Arts & Social Sciences',
            'Christian Religious Studies',
            'Communication Arts / Mass Communication',
            'Criminology',
            'Economics',
            'Education (various specializations)',
            'English & Literary Studies',
            'French',
            'Geography',
            'History & International Studies',
            'Human Kinetics',
            'Languages & Linguistics',
            'Linguistics',
            'Political Science',
            'Psychology',
            'Religious Studies',
            'Sociology',
            'Social Work',

            // Sciences
            'Biochemistry',
            'Biology',
            'Botany',
            'Chemistry',
            'Computer Science',
            'Environmental Science',
            'Fisheries & Aquaculture',
            'Geography',
            'Geology / Earth Sciences',
            'Industrial Chemistry',
            'Mathematics',
            'Microbiology',
            'Physics',
            'Plant Science',
            'Zoology',

            // Engineering & Technology
            'Agricultural Engineering',
            'Chemical Engineering',
            'Civil Engineering',
            'Computer Engineering',
            'Electrical / Electronic Engineering',
            'Mechanical Engineering',
            'Mechatronics Engineering',
            'Metallurgical / Materials Engineering',
            'Petroleum Engineering',
            'Telecommunications Engineering',
            'Industrial and Production Engineering',
            'Systems Engineering',
            'Biomedical Engineering',

            // Health Sciences & Allied Fields
            'Anatomy',
            'Anatomy & Physiology',
            'Anatomy & Cell Biology',
            'Biochemistry',
            'Environmental Health',
            'Human Nutrition & Dietetics',
            'Medical Laboratory Science',
            'Medicine and Surgery (MBBS)',
            'Medical Radiography',
            'Nursing',
            'Optometry',
            'Pharmacy',
            'Physiotherapy / Physical Therapy',
            'Public Health',
            'Radiography',
            'Toxicology',
            'Dental Surgery / Dentistry',

            // Education (All Specializations)
            'Education & Mathematics',
            'Education & Physics',
            'Education & Biology',
            'Education & Chemistry',
            'Education & Geography',
            'Education & English Language',
            'Education & Social Studies',
            'Education & Computer Science',
            'Education & Economics',
            'Education & Political Science',
            'Education & French',

            // Agricultural & Environmental Sciences
            'Agriculture',
            'Agricultural Economics & Extension',
            'Animal Science',
            'Crop Science',
            'Forestry & Wildlife',
            'Soil Science',
            'Environmental Management & Toxicology',
            'Urban & Regional Planning',

            // Computer, IT & Cyber Fields
            'Software Engineering',
            'Cyber Security',
            'Information Technology (IT)',
            'Artificial Intelligence (AI)',
            'Data Science',
            'Information Systems',
            'Network & System Security',
            'Computer Applications',

            // Arts, Design & Creative Fields
            'Architecture',
            'Fine & Applied Arts',
            'Industrial Design',
            'Theatre Arts',
            'Performing Arts',
            'Music',
            'Fashion Design',
            'Graphic Design',
            'Interior Design',
        ];

        sort($courses, SORT_STRING); // Alphabetically sort the courses
        return $courses;
    }
}



if (!function_exists('getMonths')) {
    function getMonths()
    {
        $months = [
            'January' => 1,
            'February' => 2,
            'March' => 3,
            'April' => 4,
            'May' => 5,
            'June' => 6,
            'July' => 7,
            'August' => 8,
            'September' => 9,
            'October' => 10,
            'November' => 11,
            'December' => 12,
        ];

        return $months;
    }
}

if (!function_exists('getCommunityPortfolios')) {
    function getCommunityPortfolios()
    {
        $portfolios = [
            // 1 => 'Admin',
            2 => 'Member',
            // 3 => 'Alumni',
            // 3 => 'President',
            // 4 => 'Publicity Secretary',
            // 5 => 'Media Coordinator',
            // 6 => 'Assistant Publicity Secretary',
            // 7 => 'General Secretary',
            // 8 => 'Assistant General Secretary',
            // 9 => 'Assistant Music Director 1',
            // 10 => 'Assistant Music Director 2',
            // 11 => 'Evangelism Secretary 1',
            // 12 => 'Vice President',
            // 13 => 'Assistant Bible Studies Secretary',
            // 14 => 'Special Duty',
            // 15 => 'Head of Musicians',
            // 16 => 'Sister Cordinator',
            // 17 => 'Assistant Sister Cordinator 1',
            // 18 => 'Assistant Sister Cordinator 2',
            // 19 => 'Organizing Secretary 1',
            // 20 => 'Organizing Secretary 2',
            // 21 => 'Editor In Chief',
            // 22 => 'Technical Director 1',
            // 23 => 'Technical Director 2',
            // 24 => 'Music Director',
            // 25 => 'Financial Secretary',
            // 27 => 'Technical Director 2',
            // 28 => 'Bible Study Secretary',
            // 29 => 'Treasurer',
            // 31 => 'Assistant Sis Cord 1',
            // 32 => 'Assistant Sis Cord 2',
            // 33 => 'Prayer Secretary',
            // 34 => 'Assistant Prayer Secretary',
            // 35 => 'Health Officer',
            // 36 => 'Drama Secretary',
            // 37 => 'Alumni Liaison Officer',
            // 38 => 'Transport Secretary',
            // 39 => 'Special Duty',
            // 40 => 'Worker'
        ];

        return $portfolios;
    }
}

if (!function_exists('finSubSectionIds')) {
    function finSubSectionIds()
    {
        $finIds = [13, 14];
        return $finIds;
    }
}

if (!function_exists('chapterEmailFooter')) {
    function chapterEmailFooter(): string
    {
        $exampleProfileUrl = route('user.single', 'david-oghi');

        return "
            <hr style='margin-top:20px;margin-bottom:20px;'>

            <p style='font-size:14px;'>
                <strong>Chapter Records & Member Visibility</strong>
            </p>

            <p style='font-size:13px; line-height:1.6;'>
                Kindly note that you can manage and maintain accurate records of your chapter members and alumni through the
                <strong>Chapter Members</strong> and <strong>Chapter Alumni</strong> sections of the portal. These tools allow you to:
            </p>

            <ul style='font-size:13px; line-height:1.6;'>
                <li>Add and update member and alumni information.</li>
                <li>Upload multiple records at once using the Excel import feature.</li>
                <li>Ensure your chapter’s data remains complete and up to date.</li>
            </ul>

            <p style='font-size:13px; line-height:1.6;'>
                Maintaining accurate member and alumni records provides the following benefits:
            </p>

            <ul style='font-size:13px; line-height:1.6;'>
                <li>Each registered member receives a dedicated profile page on the <strong>GSF Directory</strong>, visible globally.</li>
                <li>Improved record keeping for administrative and historical purposes.</li>
                <li>Enhanced visibility and credibility of your chapter on the national platform.</li>
            </ul>

            <p style='font-size:13px; line-height:1.6;'>
                Example of a member profile page:<br>
                <a href=\"{$exampleProfileUrl}\" target=\"_blank\">{$exampleProfileUrl}</a>
            </p>

            <p style='font-size:13px; margin-top:15px;'>
                Thank you for your continued cooperation in keeping your chapter records accurate and up to date.
            </p>
        ";
    }
}

if (!function_exists('reportWindowStatus')) {
    function reportWindowStatus(?int $chapterId = null, ?int $daysBeforeEnd = null, ?int $daysAfterStart = null): array
    {
        // --- End Offset ---
        $rawEndOffset = stakeholderSetting('REPORT_WINDOW_START_OFFSET')
                        ?? env('REPORT_WINDOW_START_OFFSET', 5);

        $daysBeforeEnd = $daysBeforeEnd ?? (is_numeric($rawEndOffset) ? (int)$rawEndOffset : 5);


        // --- Start Offset ---
        $rawStartOffset = stakeholderSetting('REPORT_WINDOW_END_OFFSET')
                        ?? env('REPORT_WINDOW_END_OFFSET', 5);

        $daysAfterStart = $daysAfterStart ?? (is_numeric($rawStartOffset) ? (int)$rawStartOffset : 5);
        $today = Carbon::today()->startOfDay();

        $reportStartMonth = Carbon::parse(
            stakeholderSetting('REPORT_START_DATE') ?? '2025-11-01'
        )->startOfMonth();

        $allowBacklog = stakeholderSetting('ALLOW_BACKLOG_REPORT') ?? 'no';

        // =================================
        // 1️⃣ BACKLOG LOGIC (month + year columns)
        // =================================
        if ($allowBacklog === 'yes' && $chapterId) {

            $submittedMonths = StakeholderReport::where('chapter_id', $chapterId)
                ->select('month', 'year')
                ->get()
                ->map(fn ($r) => Carbon::create($r->year, $r->month, 1)->format('Y-m'))
                ->toArray();

            $submittedSet = array_flip($submittedMonths);

            // only check up to last completed month
            $lastCompletedMonth = $today->copy()->subMonth()->startOfMonth();

            $cursor = $reportStartMonth->copy();
            $missingMonth = null;

            while ($cursor->lte($lastCompletedMonth)) {
                $key = $cursor->format('Y-m');

                if (!isset($submittedSet[$key])) {
                    $missingMonth = $cursor->copy();
                    break;
                }

                $cursor->addMonth();
            }

            if ($missingMonth) {
                return [
                    'eligible' => true,
                    'forced' => true,
                    'month_number' => $missingMonth->format('m'),
                    'month' => $missingMonth->format('F'),
                    'year' => $missingMonth->format('Y'),
                    'window_open' => null,
                    'window_close' => null,
                    'reportMonthDate' => $missingMonth,
                    'reason' => 'previous_month_pending',
                ];
            }
        }

        // =================================
        // 2️⃣ WINDOW LOGIC
        // =================================

        // --- Previous month window ---
        $prevMonthStart = $today->copy()->subMonth()->startOfMonth();
        $prevMonthEnd   = $today->copy()->subMonth()->endOfMonth();

        $lastSundayPrevMonth = $prevMonthEnd->copy()->previous(Carbon::SUNDAY);

        $prevWindowOpen = $lastSundayPrevMonth->lt($prevMonthEnd->copy()->subDays($daysBeforeEnd))
            ? $lastSundayPrevMonth
            : $prevMonthEnd->copy()->subDays($daysBeforeEnd);

        $prevWindowClose = $prevMonthStart->copy()->addMonth()->startOfMonth()->addDays($daysAfterStart);

        // --- Current month window ---
        $currMonthStart = $today->copy()->startOfMonth();
        $currMonthEnd   = $today->copy()->endOfMonth();

        $lastSundayCurrMonth = $currMonthEnd->copy()->previous(Carbon::SUNDAY);

        $currWindowOpen = $lastSundayCurrMonth->lt($currMonthEnd->copy()->subDays($daysBeforeEnd))
            ? $lastSundayCurrMonth
            : $currMonthEnd->copy()->subDays($daysBeforeEnd);

        $currWindowClose = $currMonthStart->copy()->addMonth()->startOfMonth()->addDays($daysAfterStart);

        if ($today->between($prevWindowOpen, $prevWindowClose, false)) {
            $windowOpen = $prevWindowOpen;
            $windowClose = $prevWindowClose;
        } elseif ($today->between($currWindowOpen, $currWindowClose, false)) {
            $windowOpen = $currWindowOpen;
            $windowClose = $currWindowClose;
        } else {
            return ['eligible' => false, 'month' => null];
        }

        // ✅ Report month comes from window OPEN
        $reportMonthDate = $windowOpen->copy()->startOfMonth(); // we use window open because it is the report of the current month we are trying to get here
        // $reportMonthDate = $windowOpen->copy()->startOfMonth();
        // dd( $reportMonthDate, $windowOpen, $windowClose);
        return [
            'eligible' => true,
            'forced' => false,
            'month_number' => $reportMonthDate->format('m'),
            'month' => $reportMonthDate->format('F'),
            'year' => $reportMonthDate->format('Y'),
            'window_open' => $windowOpen->format('Y-m-d'),
            'window_close' => $windowClose->format('Y-m-d'),
            'reportMonthDate' => $reportMonthDate,
        ];
    }
}

if (!function_exists('canAddReport')) {

    function canAddReport(?int $chapterId = null, ?int $daysBeforeEnd = null, ?int $daysAfterStart = null): array
    {
        if (empty($chapterId)) {
            return [
                'eligible' => false,
                'month' => null,
                'reason' => 'missing_chapter_id',
            ];
        }

        // First: check window only
        $window = reportWindowStatus($chapterId, $daysBeforeEnd, $daysAfterStart);

        if (!$window['eligible']) {
            return [
                'eligible' => false,
                'month' => null,
                'reason' => 'report_window_closed',
            ];
        }

        // Chapter + stakeholder checks
        $chapter = Chapter::with('stakeholder')->find($chapterId);

        if (!$chapter || !$chapter->stakeholder) {
            return [
                'eligible' => false,
                'month' => null,
                'reason' => !$chapter ? 'chapter_not_found' : 'chapter_missing_stakeholder',
            ];
        }

        if (!in_array($chapter->stakeholder->role_id, chapterStakeholders())) {
            return [
                'eligible' => false,
                'month' => null,
                'reason' => 'stakeholder_role_not_allowed',
                'stakeholder_role_id' => $chapter->stakeholder->role_id,
            ];
        }

        $reportMonthDate = $window['reportMonthDate'];

        // Check duplicate report
        $reportExists = StakeholderReport::where('chapter_id', $chapterId)
            // ->where('created_at', $reportMonthDate->year)
            ->where('month', $reportMonthDate->month)
            ->where('year', $reportMonthDate->year)
            ->exists();
        if ($reportExists) {
            return [
                'eligible' => false,
                'month' => $reportMonthDate->format('F'),
                'reason' => 'duplicate_report_exists',
            ];
        }

        return [
            'eligible' => true,
            'month_number' => $window['month_number'],
            'month' => $window['month'],
            'year' => $window['year'],
            'window_open' => $window['window_open'],
            'window_close' => $window['window_close'],
        ];
    }
}


if (!function_exists('generateSampleValue')) {
    function generateSampleValue($type, $name)
    {
        $slugName = Str::slug($name, '_');

        $nameSamples = [
            'name'          => 'David Oghi',
            'gender'        => 'Male',
            'phone'         => '08143511076',
            'state'         => 'Lagos',
            'country'       => 'Nigeria',
            'chapter'       => Chapter::where('id', 19)->value('name'),
            'chapter_id'    => Chapter::where('id', 19)->value('name'),
            'assembly_id'   => 'Wonders Cathdral, Magodo',
            'district_id'   => 'Magodo Headquarters',
            'region_id'     => 'Region 12',
        ];

        // Check for manual override
        foreach ($nameSamples as $key => $value) {
            if (str_contains($slugName, $key)) {
                return $value;
            }
        }

        return match (strtolower($type)) {
            'email'     => fake()->safeEmail(),
            'phone'     => fake()->phoneNumber(),
            'number'    => fake()->numberBetween(10, 500),
            'text'      => fake()->sentence(3),
            'name'      => fake()->name(),
            default     => fake()->word(),
        };
    }
}

if (!function_exists('participantAllowedUpdateFields')) {
    function participantAllowedUpdateFields()
    {
        return ['name', 'gender','phone'];
    }
}

if (!function_exists('chapterStakeholders')) {
    function chapterStakeholders()
    {
        $roles = StakeholderRole::whereIn('slug', ['chapter-representative'])->pluck('id')->toArray();
        return $roles;
    }
}

if (!function_exists('portfolioStakeholders')) {
    function portfolioStakeholders()
    {
        $roles = StakeholderRole::whereIn('slug', ['portfolio'])->pluck('id')->toArray();
        return $roles;
    }
}

if (!function_exists('finStakeholders')) {
    function finStakeholders($user)
    {
        $designation_id = $user->designation_id;
        $role_id = $user->role_id;

        if(in_array($designation_id, [122]) && in_array($role_id, [7])){
            return true;
        }

        return false;
    }
}

if (!function_exists('zoneStakeholders')) {
    function zoneStakeholders()
    {
        $roles = StakeholderRole::whereIn('slug', ['zonal-pastor'])->pluck('id')->toArray();
        return $roles;
    }
}

if (!function_exists('fieldStakeholders')) {
    function fieldStakeholders()
    {
        $roles = StakeholderRole::whereIn('slug', ['field-pastor'])->pluck('id')->toArray();
        return $roles;
    }
}

if (!function_exists('secretariatStakeholders')) {
    function secretariatStakeholders()
    {
        $roles = StakeholderRole::whereIn('slug', ['secretariat'])->pluck('id')->toArray();
        return $roles;
    }
}

if (!function_exists('ncpStakeholders')) {
    function ncpStakeholders()
    {
        $roles = StakeholderRole::whereIn('slug', ['ncp'])->pluck('id')->toArray();
        return $roles;
    }
}


if (!function_exists("hostelAssignmentTypes")) {
    function hostelAssignmentTypes()
    {
        return [
            'full-random' => 'Fully Randomized (Gender Exclusive)',
            'random' => 'Random (Category Exclusive)',
            'based_on_chapter' => 'Based On Chapter (Category Exclusive)',
            'based_on_field' => 'Based On Field (Category Exclusive)',
            'based_on_chapter_with_category' => 'Based On Chapter (Category Inclusive)',
            'based_on_field_with_category' => 'Based On Field (Category Inclusive)'
        ];
    }
}

if (!function_exists("servicePointAssignmentTypes")) {
    function servicePointAssignmentTypes()
    {
        return [
            'full-random' => 'Fully Randomized',
            'random' => 'Random (Category Exclusive)',
            'based_on_chapter' => 'Based On Chapter (Category Exclusive)',
            'based_on_field' => 'Based On Field (Category Exclusive)',
            'based_on_gender' => 'Based On Gender (Category Exclusive)',
            'based_on_chapter_with_category' => 'Based On Chapter (Category Inclusive)',
            'based_on_field_with_category' => 'Based On Field (Category Inclusive)'
        ];
    }
}

if (!function_exists("reformatRegistrationFields")) {
    function reformatRegistrationFields($fields)
    {
        return collect($fields)->map(function ($field) {
            $name = strtolower($field->name ?? '');

            switch (true) {
                case in_array($name, ['chapter', 'chapter_id']):
                    $field->options = Chapter::select('id', 'name')->get();
                    break;

                case in_array($name, ['field', 'field_id']):
                    $field->options = Field::select('id', 'name')->get();
                    break;
                    // add more mappings easily later:
                    // case in_array($name, ['department', 'department_id']):
                    //     $options = Department::select('id', 'name')->get();
                    //     break;
            }

            return $field;
        })->values()->toArray();
    }
}


if (!function_exists("currency")) {
    function currency()
    {
        return 'NGN';
    }
}

if (!function_exists("currency_symbol")) {
    function currency_symbol()
    {
        return '&#8358;';
    }
}

if (!function_exists("activeConferenceEdition")) {
    function activeConferenceEdition()
    {
        $conference = ConferenceEdition::where('status', 'active')->where('close_registration', '>', date('Y-m-d'))->first();
        return $conference;
    }
}

if (!function_exists("menu")) {
    function menu(){
        $menu = [
            [
                'route' => 'directory.index',
                'name' => 'Directory'
            ],
            [
                'route' => 'people.campuses',
                'name' => 'Campuses'
            ],
            [
                'route' => 'people.alumni',
                'name' => 'Alumni'
            ],
            [
                'route' => 'people.students',
                'name' => 'Members'
            ],
            [
                'route' => 'people.nec',
                'name' => 'NEC'
            ],
            [
                'route' => 'campus.tracker',
                'name' => 'Campus Tracker'
            ],
            // [
            //     'route' => 'people.programs',
            //     'name' => 'Events'
            // ]
        ];

        return $menu;
    }
}

if (!function_exists("frontendTemplate")) {
    function frontendTemplate(){
        return GeneralSetting::first()->frontend_template;
    }
}

if (!function_exists("getDayWithSuffix")) {
    function getDayWithSuffix($day)
    {
        if (!in_array(($day % 100), array(11, 12, 13))) {
            switch ($day % 10) {
                case 1:
                    return $day . 'st';
                case 2:
                    return $day . 'nd';
                case 3:
                    return $day . 'rd';
            }
        }
        return $day . 'th';
    }
}

if (!function_exists("formatDates")) {
    function formatDates($start, $end)
    {
        $startDate = Carbon::parse($start);
        $endDate = Carbon::parse($end);

        $startDay = getDayWithSuffix($startDate->day);
        $endDay = getDayWithSuffix($endDate->day);

        $monthYear = $startDate->format('F, Y');

        return "{$startDay} - {$endDay} {$monthYear}";
    }
}


if (!function_exists('generalSetting')) {
    function generalSetting($columns = ['*'])
    {
        $query = GeneralSetting::query();

        if (is_array($columns)) {
            $settings = $query->first($columns);
        } else {
            $settings = $query->value($columns);
        }

        return $settings ?? null;
    }
}

if (!function_exists('stakeholderSetting')) {
    function stakeholderSetting(string|array $key = '*')
    {
        // Return all settings as key => value
        if ($key === '*') {
            return StakeholderSetting::pluck('value', 'key')->toArray();
        }

        // Return multiple keys
        if (is_array($key)) {
            return StakeholderSetting::whereIn('key', $key)
                ->pluck('value', 'key')
                ->toArray();
        }

        // Return single key
        return StakeholderSetting::where('key', $key)
            ->value('value');
    }
}

if (!function_exists('conferenceSpeakers')) {
    function conferenceSpeakers()
    {
        return [
            // [
            //     'name' => 'Joshua Henry',
            //     'title' => 'Chief AI Scientist, OpenAI',
            //     'image' => 'conference_templates/template3/images/speakers/1.png',
            // ],
            // [
            //     'name' => 'Leila Zhang',
            //     'title' => 'VP of Machine Learning, Google',
            //     'image' => 'conference_templates/template3/images/speakers/2.png',
            // ],
            // [
            //     'name' => 'Carlos Rivera',
            //     'title' => 'Founder & CEO, NeuralCore',
            //     'image' => 'conference_templates/template3/images/speakers/3.png',
            // ],
        ];
    }
}

if (!function_exists('conferenceSchedule')) {
    function conferenceSchedule()
    {
        return [
            // [
            //     'day' => 'Day 1',
            //     'date' => 'Thursday, April 2, 2026',
            //     'sessions' => [
            //         [
            //             'time' => '08:00 AM – 09:30 AM',
            //             'speaker' => 'Pastor David O.',
            //             'position' => 'Conference Host',
            //             'image' => 'conference_templates/template3/images/speakers/1.png',
            //             'title' => 'Opening Session: The Shining Lights',
            //             'description' => 'A grand opening declaring the theme — “The Shining Lights” (Proverbs 4:18). Step into four days of divine encounter, worship, and illumination.',
            //         ],
            //         [
            //             'time' => '10:00 AM – 12:00 PM',
            //             'speaker' => 'Rev. Grace Eze',
            //             'position' => 'Guest Minister',
            //             'image' => 'conference_templates/template3/images/speakers/2.png',
            //             'title' => 'Session: Walking in the Light of God’s Word',
            //             'description' => 'Discover the transforming power of living daily by the Word and shining God’s truth in every area of your life.',
            //         ],
            //         [
            //             'time' => '02:00 PM – 04:00 PM',
            //             'speaker' => 'Evangelist Samuel Adeyemi',
            //             'position' => 'Youth Missionary',
            //             'image' => 'conference_templates/template3/images/speakers/3.png',
            //             'title' => 'Workshop: Rekindling the Fire of Youth Evangelism',
            //             'description' => 'A practical training on how to be a light in schools, campuses, and communities — carrying the fire of revival wherever you go.',
            //         ],
            //         [
            //             'time' => '06:00 PM – 08:00 PM',
            //             'speaker' => 'Pastor (Mrs.) Joy Akande',
            //             'position' => 'Women of Faith Network',
            //             'image' => 'conference_templates/template3/images/speakers/4.png',
            //             'title' => 'Evening Revival: Let Your Light Shine',
            //             'description' => 'A stirring revival service calling all believers to rise and shine as ambassadors of Christ in a dark world.',
            //         ],
            //     ],
            // ],
            // [
            //     'day' => 'Day 2',
            //     'date' => 'Friday, April 3, 2026',
            //     'sessions' => [
            //         [
            //             'time' => '08:00 AM – 09:30 AM',
            //             'speaker' => 'Minister John Paul',
            //             'position' => 'Worship Leader',
            //             'image' => 'conference_templates/template3/images/speakers/1.png',
            //             'title' => 'Morning Worship & Exhortation',
            //             'description' => 'A powerful morning of worship and short exhortation to set the tone for the day’s divine encounters.',
            //         ],
            //         [
            //             'time' => '10:00 AM – 12:30 PM',
            //             'speaker' => 'Rev. Naomi Okafor',
            //             'position' => 'Bible Teacher',
            //             'image' => 'conference_templates/template3/images/speakers/2.png',
            //             'title' => 'Bible Study: Growing Brighter Daily',
            //             'description' => 'A deep dive into Proverbs 4:18, uncovering how every believer is called to increase in light, grace, and purpose daily.',
            //         ],
            //         [
            //             'time' => '02:00 PM – 04:00 PM',
            //             'speaker' => 'Panel of Young Ministers',
            //             'position' => 'Youth Forum',
            //             'image' => 'conference_templates/template3/images/speakers/1.png',
            //             'title' => 'Youth Panel: Being a Light in a Digital World',
            //             'description' => 'An interactive youth session discussing practical ways to shine for Christ in the media, tech, and creative industries.',
            //         ],
            //         [
            //             'time' => '06:00 PM – 08:30 PM',
            //             'speaker' => 'Pastor Victor A.',
            //             'position' => 'Lead Pastor, Gospel City',
            //             'image' => 'conference_templates/template3/images/speakers/3.png',
            //             'title' => 'Evening Power Night: Manifesting the Glory',
            //             'description' => 'A night of worship, deliverance, and impartation. Come ready for miracles, healing, and encounters with the Holy Spirit.',
            //         ],
            //     ],
            // ],
            // [
            //     'day' => 'Day 3',
            //     'date' => 'Saturday, April 4, 2026',
            //     'sessions' => [
            //         [
            //             'time' => '08:00 AM – 09:30 AM',
            //             'speaker' => 'Minister Peace O.',
            //             'position' => 'Prayer Coordinator',
            //             'image' => 'conference_templates/template3/images/speakers/2.png',
            //             'title' => 'Morning Prayer Fire',
            //             'description' => 'Join hundreds of believers as we intercede for the nations, the youth, and a greater move of God’s light.',
            //         ],
            //         [
            //             'time' => '10:00 AM – 12:00 PM',
            //             'speaker' => 'Dr. Caleb Johnson',
            //             'position' => 'Guest Minister',
            //             'image' => 'conference_templates/template3/images/speakers/3.png',
            //             'title' => 'Session: Disciples of Light — Transforming the World',
            //             'description' => 'Discover your calling as a disciple of light and how to influence your generation for Christ through service and love.',
            //         ],
            //         [
            //             'time' => '02:00 PM – 04:30 PM',
            //             'speaker' => 'Pastor Emmanuel A.',
            //             'position' => 'Youth Director',
            //             'image' => 'conference_templates/template3/images/speakers/2.png',
            //             'title' => 'Workshop: Leadership by the Light',
            //             'description' => 'Training session on spiritual leadership, excellence, and integrity for youth leaders and ministry workers.',
            //         ],
            //         [
            //             'time' => '06:00 PM – 08:30 PM',
            //             'speaker' => 'Guest Music Ministers',
            //             'position' => 'Concert Night',
            //             'image' => 'conference_templates/template3/images/speakers/1.png',
            //             'title' => 'Night of Worship: Shine Jesus Shine',
            //             'description' => 'A spirit-filled worship concert featuring anointed music ministers, setting hearts ablaze for God’s glory.',
            //         ],
            //     ],
            // ],
            // [
            //     'day' => 'Day 4',
            //     'date' => 'Sunday, April 5, 2026',
            //     'sessions' => [
            //         [
            //             'time' => '08:00 AM – 09:00 AM',
            //             'speaker' => 'Minister Sarah I.',
            //             'position' => 'Choir Director',
            //             'image' => 'conference_templates/template3/images/speakers/1.png',
            //             'title' => 'Morning Worship & Thanksgiving',
            //             'description' => 'A joyful thanksgiving session filled with praises as we celebrate the move of God throughout NAYOCO 2026.',
            //         ],
            //         [
            //             'time' => '09:30 AM – 12:00 PM',
            //             'speaker' => 'Rev. (Dr.) Michael Okechukwu',
            //             'position' => 'General Overseer',
            //             'image' => 'conference_templates/template3/images/speakers/2.png',
            //             'title' => 'Final Message: The Light That Never Fades',
            //             'description' => 'A closing message on sustaining the fire and walking continually in the light of Christ.',
            //         ],
            //         [
            //             'time' => '01:00 PM – 03:00 PM',
            //             'speaker' => 'All Ministers',
            //             'position' => 'Closing Ceremony',
            //             'image' => 'conference_templates/template3/images/speakers/4.png',
            //             'title' => 'Commissioning & Prophetic Blessing',
            //             'description' => 'Final prayers, declarations, and sending forth — go and shine your light across the world!',
            //         ],
            //     ],
            // ],
        ];
    }
}

if (!function_exists('conferencePlans')) {
    function conferencePlans($setting, ?array $ids = null)
    {
        $plans = [
            [
                'title' => 'Single Registration',
                'items' => ['Students', 'Working Youths', 'Artisans'],
                'price' => number_format($setting->registration_fee),
                'route_id' => 1,
                'show' => isset($setting->lock_online_payment) && $setting->lock_online_payment == 'no',
                'per_participant' => false,
            ],
            // [
            //     'title' => 'Mass Registration',
            //     'items' => ['2 or more Undergraduates', '2 or more SSS Students', '2 or more Youths'],
            //     'price' => number_format($setting->registration_fee),
            //     'route_id' => 2,
            //     'show' => isset($setting->lock_online_payment) && $setting->lock_online_payment == 'no',
            //     'per_participant' => true,
            // ],
            // [
            //     'title' => 'Alumni Registration',
            //     'items' => ['GSF Alumni', 'Youth Corpers', 'Senior Friends'],
            //     'price' => number_format($setting->new_alumni_registration_fee) . ' - ₦' . number_format($setting->alumni_registration_fee),
            //     'route_id' => 3,
            //     'show' => isset($setting->lock_online_payment) && $setting->lock_online_payment == 'no',
            //     'per_participant' => false,
            // ],
        ];

        return $plans;
    }
}

if (!function_exists('paginationIndex')) {
    function paginationIndex($paginator, $loop)
    {
        if (!$paginator || !method_exists($paginator, 'firstItem')) {
            return $loop->iteration;
        }

        return $paginator->firstItem() + $loop->index;
    }
}


if (! function_exists('awardFormFields')) {

    function awardFormFields(): array
    {
        $fields = config('award-form');

        $fields['chapter_id']['options'] = Chapter::actualCampus()
            ->orderBy('name')
            ->get()
            ->map(fn (Chapter $chapter) => [
                'value' => $chapter->id,
                'label' => $chapter->name,
            ])
            ->toArray();

        return $fields;
    }
}

if (!function_exists('isAdmin')){
    function isAdmin($user = null) : array
    {
        $impersonatingStakeholder = session('impersonator_guard') === 'stakeholder'
            || session('switchuser_guard') === 'stakeholder';

        if (!$user) {
            $user = $impersonatingStakeholder
                ? (auth()->guard('stakeholder')->user() ?? auth()->user())
                : (auth()->user()
                    ?? auth()->guard('stakeholder')->user()
                    ?? auth()->guard('web')->user());
        }

        if (!$user) {
            return [
                'status' => false,
                'user' => null,
                'userRole' => null
            ];
        }

        $roleValue = null;

        if (is_object($user)) {
            if (isset($user->role_id)) {
                $roleValue = $user->role_id;
            } elseif (isset($user->role)) {
                $roleValue = is_object($user->role) ? ($user->role->id ?? null) : $user->role;
            }
        } elseif (is_array($user)) {
            $roleValue = $user['role_id'] ?? ($user['role'] ?? null);
        }

        $isAdmin = (!is_null($roleValue) && (int)$roleValue === 1);

        return [
            'status' => $isAdmin && ! $impersonatingStakeholder,
            'user' => $user,
            'userRole' => (int)($user->role_id ?? $user->role ?? 0)
        ];
    }
}

if (!function_exists('awardSettings')){
    function awardSettings() : AwardSetting
    {
        return AwardSetting::first();
    }
}

if (!function_exists('resolveAwardPermissions')) {
    function resolveAwardPermissions(Award $award, $user = null): object
    {
        // Resolve user session context defensively
        if (!$user) {
            $user = auth()->user() ?? auth()->guard('stakeholder')->user();
        }

        // Fail-secure fallback if parameters are completely missing
        if (!$user || !$award) {
            return (object) [
                'canAct'          => false,
                'canEdit'         => false,
                'approveRoute'    => '#',
                'rejectRoute'     => '#',
                'tooltipApprove'  => '',
                'tooltipReject'   => ''
            ];
        }

        $isAdminDetails        = isAdmin();
        $isAdmin = $isAdminDetails['status'];
        $userRole = $isAdminDetails['userRole'];

        $settings       = awardSettings();

        $canAct         = false;
        $canEdit        = $isAdmin; // Admins bypass permission clamps natively
        $canComment     = false;
        $approveRoute   = '#';
        $rejectRoute    = '#';
        $tooltipApprove = '';
        $tooltipReject  = '';

        // try {

        //     if (in_array($userRole, chapterStakeholders()) && in_array((int)$award->chapter_status, [0, 2])) {
        //         $canAct         = $settings->allow_chapter_approval ?? true;
        //         $canEdit        = $settings->allow_chapter_edit ?? 0;
        //         $canComment     = $settings->allow_chapter_comment ?? 0;
        //         $approveRoute   = route('stakeholders.award.approve', $award->id);
        //         $rejectRoute    = route('stakeholders.award.reject', $award->id);
        //         $tooltipApprove = 'Approve for Chapter';
        //         $tooltipReject  = 'Reject for Chapter';
        //     }elseif (in_array($userRole, zoneStakeholders()) && in_array((int)$award->zone_status, [0, 2])) {
        //         $canAct         = $settings->allow_zone_approval ?? true;
        //         $canEdit        = (bool)($settings['allow_zone_edit'] ?? false);
        //         $canComment     = $settings->allow_zone_comment ?? 0;
        //         $approveRoute   = route('stakeholders.award.approve', $award->id);
        //         $rejectRoute    = route('stakeholders.award.reject', $award->id);
        //         $tooltipApprove = 'Approve for Zone';
        //         $tooltipReject  = 'Reject for Zone';
        //     // }elseif (in_array($userRole, fieldStakeholders()) && (int)$award->zone_status === 1 && in_array((int)$award->field_status, [0, 2])) {
        //     }elseif (in_array($userRole, fieldStakeholders()) && in_array((int)$award->field_status, [0, 2])) {
        //         $canAct         = $settings->allow_field_approval ?? true;
        //         $canEdit        = (bool)($settings['allow_field_edit'] ?? false);
        //         $canComment     = $settings->allow_field_comment ?? 0;
        //         $approveRoute   = route('stakeholders.award.approve', $award->id);
        //         $rejectRoute    = route('stakeholders.award.reject', $award->id);
        //         $tooltipApprove = 'Approve for Field';
        //         $tooltipReject  = 'Reject for Field';

        //     }
        //     // NATIONAL SECRETARIAT & NCP TIER EVALUATION (Requires Zone & Field Approval)
        //     elseif ($isAdmin || in_array($userRole, array_merge(secretariatStakeholders(), ncpStakeholders()))
        //             && (int)$award->zone_status === 1
        //             && (int)$award->field_status === 1
        //             && in_array((int)$award->national_status, [0, 2])) {

        //         $canAct         = true;
        //         $canEdit        = true;
        //         $canComment     = true;
        //         $approveRoute   = route('award.approve', $award->id);
        //         $rejectRoute    = route('award.reject', $award->id);
        //         $tooltipApprove = 'Approve for National';
        //         $tooltipReject  = 'Reject for National';
        //     }
        // } catch (\Throwable $e) {

        //     report($e);
        // }
        try {
            if (
                in_array($userRole, chapterStakeholders())
                && in_array((int) $award->chapter_status, [0, 2])
            ) {

                $canAct     = ! $settings->allow_chapter_approval?->isPast();
                $canEdit    = ! $settings->allow_chapter_edit?->isPast();
                $canComment = ! $settings->allow_chapter_comment?->isPast();

                $approveRoute   = route('stakeholders.award.approve', $award->id);
                $rejectRoute    = route('stakeholders.award.reject', $award->id);
                $tooltipApprove = 'Approve for Chapter';
                $tooltipReject  = 'Reject for Chapter';

            } elseif (
                in_array($userRole, zoneStakeholders())
                && in_array((int) $award->zone_status, [0, 2])
            ) {

                $canAct     = ! $settings->allow_zone_approval?->isPast();
                $canEdit    = ! $settings->allow_zone_edit?->isPast();
                $canComment = ! $settings->allow_zone_comment?->isPast();

                $approveRoute   = route('stakeholders.award.approve', $award->id);
                $rejectRoute    = route('stakeholders.award.reject', $award->id);
                $tooltipApprove = 'Approve for Zone';
                $tooltipReject  = 'Reject for Zone';

            } elseif (
                in_array($userRole, fieldStakeholders())
                && in_array((int) $award->field_status, [0, 2])
            ) {

                $canAct     = ! $settings->allow_field_approval?->isPast();
                $canEdit    = ! $settings->allow_field_edit?->isPast();
                $canComment = ! $settings->allow_field_comment?->isPast();

                $approveRoute   = route('stakeholders.award.approve', $award->id);
                $rejectRoute    = route('stakeholders.award.reject', $award->id);
                $tooltipApprove = 'Approve for Field';
                $tooltipReject  = 'Reject for Field';

            } elseif (
                $isAdmin
                || (
                    in_array(
                        $userRole,
                        array_merge(
                            secretariatStakeholders(),
                            ncpStakeholders()
                        )
                    )
                    && (int) $award->zone_status === 1
                    && (int) $award->field_status === 1
                    && in_array((int) $award->national_status, [0, 2])
                )
            ) {

                $canAct     = true;
                $canEdit    = true;
                $canComment = true;

                $approveRoute   = route('award.approve', $award->id);
                $rejectRoute    = route('award.reject', $award->id);
                $tooltipApprove = 'Approve for National';
                $tooltipReject  = 'Reject for National';
            }

        } catch (\Throwable $e) {

            report($e);
        }

        return (object) [
            'canAct'          => $canAct,
            'canEdit'         => $canEdit,
            'canComment'      => $canComment,
            'approveRoute'    => $approveRoute,
            'rejectRoute'     => $rejectRoute,
            'tooltipApprove'  => $tooltipApprove,
            'tooltipReject'   => $tooltipReject
        ];
    }
}

if (!function_exists('resolveAwardIndexContext')) {
    /**
     * Resolves layout grid architecture, structural visibility rules,
     * editing permissions based on global settings, and static translation maps.
     *
     * @param mixed|null $user Optional user context override
     * @return object Clean fluent property object map
     */
    function resolveAwardIndexContext($user = null): object
    {
        if (!$user) {
            $user = auth()->user() ?? auth()->guard('stakeholder')->user();
        }

        $settings = awardSettings();

        if (!$user) {
            return (object) [
                'canViewChapter' => false,
                'canEdit'        => false,
                'canViewZone'    => false,
                'canViewField'   => false,
                'hierarchyCount' => 0,
                'hierarchyCol'   => 12,
                'statuses'       => []
            ];
        }

        $userRole = (int)($user->role_id ?? $user->role ?? 0);
        $isAdmin  = ($userRole === 1);

        $canViewChapter = $isAdmin || in_array($userRole, array_merge(fieldStakeholders(), zoneStakeholders(), secretariatStakeholders(), ncpStakeholders()));
        $canViewZone    = $isAdmin || in_array($userRole, array_merge(fieldStakeholders(), secretariatStakeholders(), ncpStakeholders()));
        $canViewField   = $isAdmin || in_array($userRole, array_merge(secretariatStakeholders(), ncpStakeholders()));

        $canEdit = $isAdmin;

        if (!$canEdit) {
            $canEdit = match(true) {
                in_array($userRole, chapterStakeholders()) => (bool) ($settings->allow_chapter_edit ?? false),
                in_array($userRole, zoneStakeholders())    => (bool) ($settings->allow_zone_edit ?? false),
                in_array($userRole, fieldStakeholders())   => (bool) ($settings->allow_field_edit ?? false),
                default                                    => false
            };
        }

        $hierarchyCount = collect([$canViewField, $canViewZone, $canViewChapter])->filter()->count();
        $hierarchyCol   = $hierarchyCount > 1 ? intval(12 / $hierarchyCount) : 4;

        $approvalStatuses = [
            'zone_pending'      => 'Zone Pending',      'zone_approved'     => 'Zone Approved',     'zone_rejected'     => 'Zone Rejected',
            'field_pending'     => 'Field Pending',     'field_approved'    => 'Field Approved',    'field_rejected'    => 'Field Rejected',
            'national_pending'  => 'National Pending',  'national_approved' => 'National Approved', 'national_rejected' => 'National Rejected',
        ];

        return (object) [
            'canViewChapter' => $canViewChapter,
            'canEdit'        => $canEdit,
            'canViewZone'    => $canViewZone,
            'canViewField'   => $canViewField,
            'hierarchyCount' => $hierarchyCount,
            'hierarchyCol'   => $hierarchyCol,
            'statuses'       => $approvalStatuses
        ];
    }
}

if (!function_exists('campusImagePath')) {
    function campusImagePath($campus): string
    {
        if (filled($campus?->banner)) {
            return $campus->banner;
        }

        $name = Str::lower(trim((string) ($campus?->name ?? '')));
        foreach (config('campus_images.matches', []) as $match => $path) {
            if (Str::contains($name, $match)) {
                return $path;
            }
        }

        $fallbacks = config('campus_images.fallbacks', []);
        if ($fallbacks === []) {
            return 'site/images/campuses/campus-gate-fallback.png';
        }

        return $fallbacks[abs(crc32($name ?: (string) ($campus?->id ?? 'campus'))) % count($fallbacks)];
    }
}

if (!function_exists('versionedAsset')) {
    /**
     * Build a public asset URL with a filesystem version so changed files do not
     * keep the same browser cache key after deployment or upload.
     */
    function versionedAsset(string $path): string
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        $relativePath = ltrim((string) parse_url($path, PHP_URL_PATH), '/');
        // IMAGE_UPLOAD_PATH is the shared public_html directory in production.
        // Prefer it so a copied or manually replaced public file drives the URL
        // version; fall back to the checked-out application's public directory.
        $candidates = [
            rtrim((string) config('filesystems.image_upload_path', public_path()), '/').'/'.$relativePath,
            base_path('public/'.$relativePath),
        ];

        $version = null;
        foreach (array_unique($candidates) as $candidate) {
            if (is_file($candidate)) {
                $version = filemtime($candidate);
                break;
            }
        }

        $url = asset($relativePath);

        if ($version === null) {
            return $url;
        }

        return $url.(str_contains($url, '?') ? '&' : '?').'v='.$version;
    }
}
