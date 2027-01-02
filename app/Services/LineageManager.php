<?php

namespace App\Services;

use App\Models\Mustang\Mustang;
use App\Models\Mustang\MustangLineage;
use App\Models\Mustang\MustangLineageRestriction;
use Illuminate\Support\Facades\DB;

class LineageManager extends Service {
    /*
    |--------------------------------------------------------------------------
    | Lineage Manager
    |--------------------------------------------------------------------------
    |
    | Handles the creation and editing of mustang lineages.
    | Ported from the Character Lineages extension by Pure09 (DeeP-ci).
    |
    */

    /**
     * Creates or updates a mustang's lineage.
     *
     * @param array                 $data
     * @param Mustang               $mustang
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function updateLineage($data, $mustang, $user) {
        DB::beginTransaction();

        try {
            // Players' Genos get their parents when they're born. Only staff can change a lineage after that.
            if (!$mustang->wasRecentlyCreated && !$user->hasPower('manage_mustangs')) {
                throw new \Exception('You do not have the required permissions to do this.');
            }
            if (MustangLineageRestriction::levelFor($mustang) >= MustangLineageRestriction::NO_LINEAGE) {
                throw new \Exception('This mustang\'s category, species or subtype can\'t have lineages.');
            }

            $lineage = MustangLineage::where('mustang_id', $mustang->id)->lockForUpdate()->first() ?? new MustangLineage;
            $columns = $this->readAncestors($data['lineage'] ?? [], $lineage);
            if (isset($data['lineage_autofill']) && $data['lineage_autofill']) {
                $columns = $this->autofill($columns, $lineage);
            }
            $this->checkAncestors($columns, $lineage, $mustang);

            if (!array_filter($columns) && !$lineage->exists) {
                return $this->commitReturn(true);
            }

            $lineage->mustang_id = $mustang->id;
            $lineage->forceFill($columns);
            if ($lineage->isDirty()) {
                $newParents = $lineage->isDirty(['sire_id', 'dam_id']);
                $lineage->save();
                if ($mustang->is_geno && $newParents) {
                    $this->saveParentGenotypes($mustang, $lineage);
                }

                // Creation is already logged
                if (!$mustang->wasRecentlyCreated) {
                    (new MustangManager)->createLog($user->id, null, null, null, $mustang->id, 'Lineage Updated', null, 'mustang');
                    if (!$this->logAdminAction($user, 'Updated Lineage', 'Updated the lineage of '.$mustang->displayName)) {
                        throw new \Exception('Failed to log admin action.');
                    }
                }
            }

            if (isset($data['lineage_update_descendants']) && $data['lineage_update_descendants']) {
                $this->updateDescendants($mustang, $lineage);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Keeps a copy of both parents' genotypes on a Geno. The Geno Studio uses them to tell what the parents could produce,
     * even if they're changed later.
     *
     * @param Mustang        $geno
     * @param MustangLineage $lineage
     */
    private function saveParentGenotypes($geno, $lineage) {
        $genotypes = Mustang::withTrashed()->whereIn('id', array_filter([$lineage->sire_id, $lineage->dam_id]))->pluck('genotype', 'id');
        $geno->parent_genotypes = $lineage->sire_id && $lineage->dam_id
            ? ['sire' => $genotypes->get($lineage->sire_id), 'dam' => $genotypes->get($lineage->dam_id)]
            : null;
        $geno->save();
    }

    /**
     * Reads the submitted ancestors. A linked mustang always wins over a typed name.
     *
     * @param array          $input
     * @param MustangLineage $lineage
     *
     * @return array
     */
    private function readAncestors($input, $lineage) {
        $ids = array_filter(array_map(fn ($key) => (int) ($input[$key]['id'] ?? 0), array_keys(MustangLineage::ANCESTORS)));
        $mustangs = Mustang::where('is_geno', 0)->whereIn('id', $ids)->get()->keyBy('id');

        $columns = [];
        foreach (MustangLineage::ANCESTORS as $key => $label) {
            $id = (int) ($input[$key]['id'] ?? 0);
            $name = trim((string) ($input[$key]['name'] ?? ''));
            if ($id) {
                $ancestor = $mustangs->get($id);
                if (!$ancestor) {
                    throw new \Exception('The '.$label.' you picked doesn\'t exist.');
                }
                if ($lineage[$key.'_id'] != $id && MustangLineageRestriction::levelFor($ancestor) > MustangLineageRestriction::NONE) {
                    throw new \Exception($ancestor->fullName.' can\'t have descendants.');
                }
                // Kept so the name still shows if the ancestor is deleted later
                $name = mb_substr($ancestor->fullName, 0, 191);
            }
            $columns[$key.'_id'] = $id ?: null;
            $columns[$key.'_name'] = $name === '' ? null : $name;
        }

        return $columns;
    }

    /**
     * Fills in older ancestors from the lineages of the linked ones, starting from the parents.
     *
     * @param array          $columns
     * @param MustangLineage $lineage
     *
     * @return array
     */
    private function autofill($columns, $lineage) {
        foreach (array_merge(MustangLineage::generation(1), MustangLineage::generation(2)) as $key) {
            $source = $columns[$key.'_id'] ? MustangLineage::where('mustang_id', $columns[$key.'_id'])->first() : null;
            $changed = $lineage->exists && ($columns[$key.'_id'] != $lineage[$key.'_id'] || $columns[$key.'_name'] != $lineage[$key.'_name']);

            foreach (array_keys(MustangLineage::ANCESTORS) as $older) {
                $target = $key.'_'.$older;
                if (!isset(MustangLineage::ANCESTORS[$target])) {
                    continue;
                }
                if ($source && ($source[$older.'_id'] || $source[$older.'_name'])) {
                    $columns[$target.'_id'] = $source[$older.'_id'];
                    $columns[$target.'_name'] = $source[$older.'_name'];
                } elseif ($changed && $columns[$target.'_id'] == $lineage[$target.'_id'] && $columns[$target.'_name'] == $lineage[$target.'_name']) {
                    // Left over from the ancestor that was just replaced
                    $columns[$target.'_id'] = null;
                    $columns[$target.'_name'] = null;
                }
            }
        }

        return $columns;
    }

    /**
     * Checks that a lineage is possible.
     *
     * @param array          $columns
     * @param MustangLineage $lineage
     * @param Mustang        $mustang
     */
    private function checkAncestors($columns, $lineage, $mustang) {
        if ($columns['sire_id'] && $columns['sire_id'] == $columns['dam_id']) {
            throw new \Exception('The Sire and Dam can\'t be the same mustang.');
        }

        $ids = array_filter(array_map(fn ($key) => $columns[$key.'_id'], array_keys(MustangLineage::ANCESTORS)));
        if (in_array($mustang->id, $ids)) {
            throw new \Exception('A mustang can\'t be its own ancestor.');
        }

        // An ancestor that descends from this mustang would make a loop
        $loop = MustangLineage::whereIn('mustang_id', $ids)->where(function ($query) use ($mustang) {
            foreach (array_keys(MustangLineage::ANCESTORS) as $key) {
                $query->orWhere($key.'_id', $mustang->id);
            }
        })->first();
        if ($loop) {
            throw new \Exception(($loop->mustang->fullName ?? 'One of the ancestors').' is descended from this mustang, so it can\'t also be its ancestor.');
        }
    }

    /**
     * Copies a mustang's ancestors into the lineages of its descendants.
     *
     * @param Mustang        $mustang
     * @param MustangLineage $lineage
     */
    private function updateDescendants($mustang, $lineage) {
        $keys = array_merge(MustangLineage::generation(1), MustangLineage::generation(2));
        $descendants = MustangLineage::where(function ($query) use ($keys, $mustang) {
            foreach ($keys as $key) {
                $query->orWhere($key.'_id', $mustang->id);
            }
        })->lockForUpdate()->get();

        foreach ($descendants as $descendant) {
            foreach ($keys as $key) {
                if ($descendant[$key.'_id'] != $mustang->id) {
                    continue;
                }
                foreach (array_keys(MustangLineage::ANCESTORS) as $older) {
                    if (isset(MustangLineage::ANCESTORS[$key.'_'.$older])) {
                        $descendant[$key.'_'.$older.'_id'] = $lineage[$older.'_id'];
                        $descendant[$key.'_'.$older.'_name'] = $lineage[$older.'_name'];
                    }
                }
            }
            $descendant->save();
        }
    }
}
