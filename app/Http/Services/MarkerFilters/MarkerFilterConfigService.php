<?php
namespace App\Http\Services\MarkerFilters;

use App\Enums\GreenState;
use App\Enums\UserRole;
use App\Models\Park;
use App\Models\Recommendation;
use App\Models\Species;
use App\Models\HedgeRow;
use App\Models\HedgeShape;
use App\Models\InfrastructureType;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;

class MarkerFilterConfigService {
    public function get($mode = 'green', string $scope = 'local'): array
    {
        $userRole = Auth::check()
            ? Auth::user()->role
            : UserRole::GUEST;
        $config = $this->getDefaultFilters($userRole);
        $config = $this->filterConfigByMode($config, $mode);
        $config = $this->filterConfigByScope($config, $scope);
        $config = $this->filterConfigByRole($config, $userRole);
        return $config;
    }

    protected function getDefaultFilters(UserRole $userRole): array
    {
        // Get dynamic options
        $recommendations = Recommendation::select('id', 'name')->orderBy('name')->get()->toArray();
        $hedgeRows = HedgeRow::select('id', 'name')->get()->toArray();
        $hedgeShapes = HedgeShape::select('id', 'name')->get()->toArray();
        $infrastructureTypes = InfrastructureType::with('icon')
            ->get()->map(function ($type) {
                return [
                    'id' => $type->id,
                    'name' => $type->name,
                    'icon' => $type->icon?->file_path,
                ];
            })->toArray();
        $parks = $this->getParkOptions($userRole);

        $tags = Tag::visibleTo(Auth::user())->with('group')->select('id', 'name', 'type', 'tag_group_id')
            ->orderBy('name')->get()->groupBy('type')
            ->map(fn ($items) => $items->values()->toArray());
        return [ 
            'park' => $this->buildParkFilter([
                'name' => 'Парки',
                'slug' => 'park',
                'scope' => 'global',
                'open' => true,
                'checkbox' => false,
            ], $parks, $userRole),
            'infrastructure' => [
                'name' => 'Інфраструктура',
                'slug' => 'infrastructure',
                'type' => 'group',
                'children' => [
                    [
                        'name' => 'Типи інфраструктури',
                        'slug' => 'types',
                        'type' => 'infrastructureSelect',
                        'options' => $infrastructureTypes,
                    ],
                    [
                        'name' => 'Теги',
                        'slug' => 'tags',
                        'type' => 'multiselect',
                        'options' => $tags['infrastructure'] ?? [],
                    ],
                ],
            ],
            'green' =>[
                'name' => 'Зелені насадження',
                'slug' => 'green',
                'type' => 'group',
                'children' => [
                    [
                        'name' => 'Роботи',
                        'slug' => 'works',
                        'type' => 'group',
                        'role' => 'worker',
                        'children' => [
                            [
                                'name' => 'Виконання',
                                'slug' => 'completion',
                                'type' => 'multiselect',
                                'options' => [['name' => 'Виконані', 'id' => 'completed'], ['name'=>'Невиконані', 'id'=>'uncompleted']],
                            ],
                            [
                                'name' => 'Рекомендації',
                                'slug' => 'recommendations',
                                'type' => 'multiselect',
                                'options' => $recommendations,
                            ],
                            [
                                'name' => 'Дата доручення',
                                'slug' => 'recommendation_date_range',
                                'type' => 'dates',
                            ],
                            [
                                'name' => 'Дата виконання',
                                'slug' => 'execution_date_range',
                                'type' => 'dates',
                            ],
                        ],
                    ],
                    [
                        'name' => 'Загальні фільтри',
                        'slug' => 'general',
                        'type' => 'group',
                        'checkbox' => false,
                        'children' => [
                            [
                                'name' => 'Стан',
                                'slug' => 'green_state',
                                'type' => 'stateSelect',
                                'options' => GreenState::values(),
                            ],
                            [
                                'name' => 'Дата висадки',
                                'slug' => 'planting_date_range',
                                'type' => 'dates',
                            ],
                            [
                                'name' => 'Дата видалення',
                                'slug' => 'green_state_changed_at_range',
                                'type' => 'dates',
                                'visibleWhen' => [
                                    'any' => [
                                        ['path' => 'green.general.green_state', 'operator' => 'includes', 'value' => GreenState::REMOVED->value],
                                        ['path' => 'green.general.removal_as_of', 'operator' => '=', 'value' => true],
                                    ],
                                ],
                            ],
                            [
                                'name' => 'Виділ',
                                'slug' => 'plot',
                                'type' => 'plots',
                                'role' => 'viewer',
                                'scope' => 'local',
                            ],
                            [
                                'name' => 'Вік – від і до',
                                'slug' => 'age_range',
                                'type' => 'numeric',
                                'min' => 0,
                                'max' => 150,
                            ],
                            [
                                'name' => 'Теги',
                                'slug' => 'common_tags',
                                'type' => 'multiselect',
                                'options' => $tags['all'] ?? [],
                            ],
                        ],
                    ],
                    [
                        'name' => 'Дерева',
                        'slug' => 'trees',
                        'type' => 'group',
                        'children' => [
                            [
                                'name' => 'Класифікація дерев',
                                'slug' => 'species',
                                'type' => 'taxonomy',
                            ],
                            [
                                'name' => 'Теги',
                                'slug' => 'tags',
                                'type' => 'multiselect',
                                'options' => $tags['tree'] ?? [],
                            ],
                            [
                                'name' => 'Висота (м)',
                                'slug' => 'height_m',
                                'type' => 'numeric',
                                'min' => 0,
                                'max' => 50,
                            ],
                            [
                                'name' => 'Діаметр стовбура (см)',
                                'slug' => 'trunk_diameter_cm',
                                'type' => 'numeric',
                                'min' => 0,
                                'max' => 100,
                            ],
                            [
                                'name' => 'Нахил (°)',
                                'slug' => 'tilt_degree',
                                'type' => 'numeric',
                                'min' => 0,
                                'max' => 45,
                            ],
                            [
                                'name' => 'Стан крони (%)',
                                'slug' => 'crown_condition_percent',
                                'type' => 'numeric',
                                'min' => 0,
                                'max' => 100,
                                'role' => 'viewer',
                            ],
                        ],
                    ],
                    [
                        'name' => 'Кущі',
                        'slug' => 'bushes',
                        'type' => 'group',
                        'children' => [
                            [
                                'name' => 'Класифікація кущів',
                                'slug' => 'species',
                                'type' => 'taxonomy',
                            ],
                            [
                                'name' => 'Теги',
                                'slug' => 'tags',
                                'type' => 'multiselect',
                                'options' => $tags['bush'] ?? [],
                            ],
                            [
                                'name' => 'Кількість',
                                'slug' => 'quantity',
                                'type' => 'numeric',
                                'min' => 1,
                                'max' => 50,
                            ],
                        ],
                    ],
                    [
                        'name' => 'Живоплоти',
                        'slug' => 'hedges',
                        'type' => 'group',
                        'children' => [
                            [
                                'name' => 'Класифікація живоплотів',
                                'slug' => 'species',
                                'type' => 'taxonomy',
                            ],
                            [
                                'name' => 'Теги',
                                'slug' => 'tags',
                                'type' => 'multiselect',
                                'options' => $tags['hedge'] ?? [],
                            ],
                            [
                                'name' => 'Довжина (м)',
                                'slug' => 'length',
                                'type' => 'numeric',
                                'min' => 0,
                                'max' => 100,
                            ],
                            [
                                'name' => 'Тип ряду',
                                'slug' => 'type_row',
                                'type' => 'multiselect',
                                'options' => $hedgeRows,
                            ],
                            [
                                'name' => 'Форма',
                                'slug' => 'type_shape',
                                'type' => 'multiselect',
                                'options' => $hedgeShapes,
                            ],
                        ],
                    ],
                    [
                        'name' => 'Квіти',
                        'slug' => 'flowers',
                        'type' => 'group',
                        'children' => [
                            [
                                'name' => 'Класифікація квітів',
                                'slug' => 'species',
                                'type' => 'taxonomy',
                            ],
                            [
                                'name' => 'Теги',
                                'slug' => 'tags',
                                'type' => 'multiselect',
                                'options' => $tags['flower'] ?? [],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function buildParkFilter(array $base, array $parks, UserRole $userRole): array
    {
        return ($this->canUseDetailedParkFilters($userRole)) ?
            [
                ...$base,
                'type' => 'group',
                'children' => $this->buildParkFilterNodes($parks),
            ] : 
            [
                ...$base,
                'type' => 'infrastructureSelect',
                'size' => 'big',
                'options' => $parks,
            ];
    }

    protected function canUseDetailedParkFilters(UserRole $userRole): bool
    {
        return $userRole->level() >= UserRole::VIEWER->level();
    }

    protected function getParkOptions(UserRole $userRole): array
    {
        $withPlots = $this->canUseDetailedParkFilters($userRole);

        return Park::with($this->getParkRelations($userRole))
            ->select('id', 'name')
            ->orderBy('name')
            ->get()
            ->map(fn ($park) => [
                'id' => $park->id,
                'name' => $park->name,
                'icon' => $park->icon?->file_path,
                'plots' => $withPlots
                    ? $park->plots->map(fn ($plot) => [
                        'id' => $plot->id,
                        'name' => $plot->name,
                        'subplots' => $plot->subplots->map(fn ($subplot) => [
                            'id' => $subplot->id,
                            'name' => $subplot->name,
                        ])->values()->toArray(),
                    ])->values()->toArray()
                    : [],
            ])->toArray();
    }

    protected function getParkRelations(UserRole $userRole): array
    {
        return $this->canUseDetailedParkFilters($userRole) ? [
            'icon',
            'plots' => fn ($query) => $query->select('id', 'park_id', 'name')->orderBy('name'),
            'plots.subplots' => fn ($query) => $query->select('id', 'plot_id', 'name')->orderBy('name'),
        ] : ['icon'];
    }

    protected function buildParkFilterNodes(array $parks): array
    {
        return array_map(fn ($park) => [
            'name' => $park['name'],
            'slug' => (string) $park['id'],
            'type' => 'group',
            'icon' => $park['icon'],
            'children' => [
                [
                    'name' => 'Виділи',
                    'slug' => 'plots',
                    'type' => 'plots',
                    'role' => 'viewer',
                    'park_id' => $park['id'],
                    'options' => $park['plots'],
                ],
            ],
        ], $parks);
    }

    protected function filterConfigByRole(array $config, $userRole): array
    {
        foreach ($config as $key => &$node) {
            if (isset($node['role'])) {
                $requiredRole = UserRole::fromString($node['role']);
                if ($userRole->level() < $requiredRole->level()) {
                    unset($config[$key]);
                    continue;
                }
            }

            if (isset($node['children']) && is_array($node['children'])) {
                $node['children'] = $this->filterConfigByRole($node['children'], $userRole);
            }
        }

        return array_values($config);
    }

    protected function filterConfigByScope(array $config, string $scope): array
    {
        foreach ($config as $key => &$node) {
            if (isset($node['scope']) && $node['scope'] !== $scope) {
                unset($config[$key]);
                continue;
            }

            if (isset($node['children']) && is_array($node['children'])) {
                $node['children'] = $this->filterConfigByScope($node['children'], $scope);
            }
        }

        return array_values($config);
    }

    protected function filterConfigByMode(array $config, string $mode): array
    {
        if($mode === 'works') {
            $config['green']['open'] = true;
            $config['green']['checked'] = true;
            $config['green']['children'][0]['checked'] = true;
            $config['green']['children'][0]['open'] = true;
            $config['green']['children'][0]['children'][0]['options'][1]['checked'] = true;
            return [
                'park' => $config['park'],
                'green' => $config['green'],
                'infrastructure' => $config['infrastructure'],
            ];
        }

        $config[$mode]['open'] = true;
        if ($mode === 'infrastructure') {
            $config['infrastructure']['checked'] = true;
            return [
                'park' => $config['park'],
                'infrastructure' => $config['infrastructure'],
                'green' => $config['green'],
            ];
        } else {
            $config['green']['checked'] = true;
            return [
                'park' => $config['park'],
                'green' => $config['green'],
                'infrastructure' => $config['infrastructure'],
            ];
        }
    }
}
