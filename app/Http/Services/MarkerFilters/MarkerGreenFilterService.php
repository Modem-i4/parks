<?php
namespace App\Http\Services\MarkerFilters;

use App\Enums\GreenState;

class MarkerGreenFilterService {

    private array $typeMap = [
        'trees' => 'tree',
        'bushes' => 'bush',
        'hedges' => 'hedge',
        'flowers' => 'flower',
        'tags' => 'tags'
    ];

    public function apply($query, array $filters): void
    {
        $this->applyTypes($query, $filters);
        $this->applyGeneral($query, $filters);
        $this->applyWorks($query, $filters);

        if (!empty($filters['general']['common_tags'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->visibleTo(auth()->user())->whereIn('tag_id', $filters['general']['common_tags']);
            });
        }

        $query->where(function ($q) use ($filters) {
            foreach ($this->typeMap as $slug => $type) {
                if (array_key_exists($slug, $filters)) {
                    $q->orWhere(function ($q1) use ($filters, $slug, $type) {
                        $q1->where('type', $type);

                        if (!empty($filters[$slug]['tags'])) {
                            $q1->whereHas('tags', function ($t) use ($filters, $slug) {
                                $t->visibleTo(auth()->user())->whereIn('tag_id', $filters[$slug]['tags']);
                            });
                        }

                        $this->applySpecific($q1, $filters[$slug], $type);
                    });
                }
            }
        });
    }
    private function applyTypes($query, $filters) {
        
        $types = [];
        foreach ($this->typeMap as $slug => $type) {
            if (isset($filters[$slug])) {
                $types[] = $type;
            }
        }
        if(empty($types)) return;
        $query->whereIn('type', $types);
    }

    private function applyGeneral($query, $filters): void
    {
        $query->whereHas('green', function ($q) use ($filters) {
            if (!empty($filters['general']['green_state'])) {
                $q->whereIn('green_state', $filters['general']['green_state']);
            }

            if (!empty($filters['general']['green_state_changed_at_range'])) {
                [$from, $to] = $filters['general']['green_state_changed_at_range'];
                $applyRemovalDates = function ($dates) use ($from, $to) {
                    $dates->where('green_state', GreenState::REMOVED->value);
                    if ($from) $dates->whereDate('green_state_changed_at', '>=', $from);
                    if ($to) $dates->whereDate('green_state_changed_at', '<=', $to);
                };
                // Removal dates constrain removed plants only, regardless of selected states.
                $q->where(function ($states) use ($applyRemovalDates, $filters, $from) {
                    $states->where('green_state', '!=', GreenState::REMOVED->value)
                        ->orWhereNull('green_state');

                    if (!empty($filters['general']['removal_as_of']) && !$from) {
                        $states->orWhereNull('green_state_changed_at');
                    }

                    $states->orWhere($applyRemovalDates);
                });
            }

            if (!empty($filters['general']['planting_date_range'])) {
                [$from, $to] = $filters['general']['planting_date_range'];
                $q->where(function ($dates) use ($from, $to, $filters) {
                    if ($from) $dates->whereDate('planting_date', '>=', $from);
                    if ($to) $dates->whereDate('planting_date', '<=', $to);
                    if (!$from && !empty($filters['general']['planting_as_of'])) {
                        $dates->orWhereNull('planting_date');
                    }
                });
            }

            if (!empty($filters['general']['plots'])) {
                $this->applyPlots($q, $filters['general']['plots']);
            }

            if (!empty($filters['general']['age_range'])) {
                $q->whereBetween('planting_date', [
                    now()->subYears($filters['general']['age_range'][1]),
                    now()->subYears($filters['general']['age_range'][0]),
                ]);
            }

            if (!empty($filters['general']['recommendations'])) {
                $q->whereHas('works.recommendations', function ($s) use ($filters) {
                    $s->whereIn('name', $filters['general']['recommendations']);
                });
            }
        });
    }

    public function applyPlots($query, array $plots): void
    {
        $query->where(function ($pq) use ($plots) {
            foreach ($plots as $plotId => $data) {
                $pq->orWhere(function ($sq) use ($plotId, $data) {
                    $subplots = is_array($data)
                        ? array_values(array_filter($data['subplots'] ?? []))
                        : [];

                    $sq->when(
                        $subplots,
                        fn ($w) => $w->whereIn('subplot_id', $subplots),
                        fn ($w) => $w->whereHas('subplot', fn ($ssq) => $ssq->where('plot_id', $plotId))
                    );
                });
            }
        });
    }

    private function applyWorks($query, $filters): void
    {
        if (empty($filters['works'])) return;

        $query->whereHas('green.works', function ($wq) use ($filters) {
            $works = $filters['works'];
            if (!empty($works['recommendation_date_range'])) {
                [$from, $to] = $works['recommendation_date_range'];
                if ($from) $wq->whereDate('recommendation_date', '>=', $from);
                if ($to) $wq->whereDate('recommendation_date', '<=', $to);
            }

            if (!empty($works['execution_date_range'])) {
                [$from, $to] = $works['execution_date_range'];
                if ($from) $wq->whereDate('execution_date', '>=', $from);
                if ($to) $wq->whereDate('execution_date', '<=', $to);
            }

            if (!empty($works['recommendations'])) {
                $wq->whereIn('recommendation_id', $works['recommendations']);
            }

            if (!empty($works['completion'])) {
                $wq->where(function ($cq) use ($works) {
                    $states = $works['completion'];
                    if (in_array('completed', $states)) {
                        $cq->orWhereNotNull('execution_date');
                    }
                    if (in_array('uncompleted', $states)) {
                        $cq->orWhereNull('execution_date');
                    }
                });
            }
        });
    }


    private function applySpecific($query, $filters, $type): void
    {
        $query->whereHas("green.$type", function ($q) use ($filters, $type) {
            foreach ($filters as $key => $value) {
                if (in_array($key, ['tags', 'species']) || empty($value)) {
                    continue;
                }

                $column = match ($key) {
                    'height_m' => 'height_m',
                    'trunk_diameter_cm' => 'trunk_circumference_cm',
                    'tilt_degree' => 'tilt_degree',
                    'crown_condition_percent' => 'crown_condition_percent',
                    'quantity' => 'quantity',
                    'area' => 'area',
                    'length' => 'length_m',
                    'type_row' => 'hedge_row_id',
                    'type_shape' => 'hedge_shape_id',
                    default => null,
                };
                if($column == 'trunk_circumference_cm') {
                    $value = [$value[0] * M_PI, $value[1] * M_PI];
                }
                if ($column) {
                    if (in_array($key, ['type_row', 'type_shape'], true)) {
                        $q->whereIn($column, (array)$value);
                    } elseif (is_array($value)) {
                        $q->whereBetween($column, $value);
                    } else {
                        $q->whereIn($column, (array)$value);
                    }
                }
            }
                            
            if (!empty($filters['taxonomy'])) {
                $q->whereHas('green', function ($gq) use ($filters) {
                    $gq->where(function ($taxQuery) use ($filters) {
                        foreach ($filters['taxonomy'] as $tax) {
                            if (isset($tax['families'])) {
                                $taxQuery->orWhereHas("species.genus.family", function ($f) use ($tax) {
                                    $f->where('id', $tax['families']);
                                });
                            }

                            if (isset($tax['genus'])) {
                                $taxQuery->orWhereHas("species.genus", function ($g) use ($tax) {
                                    $g->where('id', $tax['genus']);
                                });
                            }

                            if (isset($tax['species'])) {
                                $taxQuery->orWhereHas("species", function ($s) use ($tax) {
                                    $s->where('id', $tax['species']);
                                });
                            }
                        }
                    });
                });
            }
        });
    }
}
