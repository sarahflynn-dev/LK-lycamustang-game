<?php

namespace App\Services\Item;

use App\Services\GenoStudioManager;
use App\Services\Service;

class GenoStudioService extends Service {
    /**
     * Retrieves any data that should be used in the item tag editing form.
     *
     * @return array
     */
    public function getEditData() {
        return [
            'effects'    => array_map(fn ($effect) => $effect['name'], GenoStudioManager::EFFECTS),
            'conditions' => array_map(fn ($condition) => $condition['name'], GenoStudioManager::CONDITIONS),
            // Which kind of target each one needs, for the form's script
            'targets'    => [
                'effect'    => array_map(fn ($effect) => $effect['target'], GenoStudioManager::EFFECTS),
                'condition' => array_map(fn ($condition) => $condition['target'], GenoStudioManager::CONDITIONS),
            ],
            'genes'      => GenoStudioManager::alleles(),
            'anomalies'  => GenoStudioManager::anomalies(),
            'maxSteps'   => self::MAX_STEPS,
            'maxRules'   => self::MAX_RULES,
        ];
    }

    /**
     * Gets what the item does.
     *
     * @param \App\Models\Item\ItemTag $tag
     *
     * @return array
     */
    public function getTagData($tag) {
        return [
            'steps'   => $tag->data['steps'] ?? [],
            'rules'   => $tag->data['rules'] ?? [],
            'message' => $tag->data['message'] ?? null,
        ];
    }

    /**
     * Saves what the item does.
     *
     * @param \App\Models\Item\ItemTag $tag
     * @param array                    $data
     *
     * @return bool
     */
    public function updateData($tag, $data) {
        try {
            $steps = [];
            foreach (array_slice(array_values((array) ($data['steps'] ?? [])), 0, self::MAX_STEPS) as $row) {
                $effect = $this->text($row, 'effect');
                if ($effect === '') {
                    continue;
                }
                if (!isset(GenoStudioManager::EFFECTS[$effect])) {
                    throw new \Exception('Please pick what the item does from the list.');
                }
                $step = ['effect' => $effect, 'target' => $this->target($row, GenoStudioManager::EFFECTS[$effect])];
                if ($effect == 'swap') {
                    $step['to'] = $this->text($row, 'to');
                    if (!$this->isGene($step['to']) || strtok($step['to'], ':') != strtok($step['target'], ':') || $step['to'] == $step['target']) {
                        throw new \Exception('An allele can only turn into a different allele of the same gene, such as Cr into prl.');
                    }
                }
                $steps[] = $step;
            }
            if (!$steps) {
                throw new \Exception('Please pick at least one thing the item does.');
            }
            if (count($steps) > 1 && in_array('reroll', array_column($steps, 'effect'))) {
                throw new \Exception('A re-roll replaces everything, so it can\'t be combined with other changes.');
            }

            $rules = [];
            foreach (array_slice(array_values((array) ($data['rules'] ?? [])), 0, self::MAX_RULES) as $row) {
                $condition = $this->text($row, 'condition');
                $message = $this->text($row, 'message');
                if ($condition === '') {
                    if ($message !== '') {
                        throw new \Exception('One of your refusal messages has no reason picked, so it would never show.');
                    }
                    continue;
                }
                if (!isset(GenoStudioManager::CONDITIONS[$condition])) {
                    throw new \Exception('Please pick each reason to refuse from the list.');
                }
                if ($message === '' || mb_strlen($message) > 300) {
                    throw new \Exception('Each reason to refuse needs a message of up to 300 characters.');
                }
                $rules[] = ['condition' => $condition, 'target' => $this->target($row, GenoStudioManager::CONDITIONS[$condition]), 'message' => $message];
            }

            $message = $this->text($data, 'message');
            if (mb_strlen($message) > 300) {
                throw new \Exception('Messages can be up to 300 characters.');
            }
            $tag->update(['data' => json_encode(['steps' => $steps, 'rules' => $rules, 'message' => $message ?: null])]);

            return true;
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return false;
    }

    /**
     * Reads a row's target, and checks that it's the kind its effect or condition needs.
     *
     * @param array $row
     * @param array $type
     *
     * @return string|null
     */
    private function target($row, $type) {
        if (!$type['target']) {
            return null;
        }
        $target = $this->text($row, $type['target']);
        if ($type['target'] == 'gene' ? !$this->isGene($target) : ($target !== '*' && !isset(GenoStudioManager::anomalies()[$target]))) {
            throw new \Exception('Please pick '.($type['target'] == 'gene' ? 'an allele' : 'an abnormality').' for "'.$type['name'].'".');
        }

        return $target;
    }

    /**
     * Whether a value is a gene in the breed, written as locus:allele.
     *
     * @param string $value
     *
     * @return bool
     */
    private function isGene($value) {
        [$locus, $allele] = array_pad(explode(':', $value, 2), 2, '');

        return in_array($allele, config('lorekeeper.genetics.loci')[$locus] ?? [], true);
    }

    /**
     * Reads a value from form data as trimmed text.
     *
     * @param mixed  $row
     * @param string $key
     *
     * @return string
     */
    private function text($row, $key) {
        return is_array($row) && is_string($row[$key] ?? null) ? trim($row[$key]) : '';
    }
    /*
    |--------------------------------------------------------------------------
    | Geno Studio Service
    |--------------------------------------------------------------------------
    |
    | Geno Studio items change a Geno without staff approval. Their settings are
    | up to MAX_STEPS changes, made in order, and up to MAX_RULES reasons to
    | refuse a Geno, each with its own message.
    |
    */

    /**
     * The most changes one item can make.
     */
    public const MAX_STEPS = 4;

    /**
     * The most refusal rules one item can have.
     */
    public const MAX_RULES = 6;
}
