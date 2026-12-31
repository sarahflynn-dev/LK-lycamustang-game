<?php

namespace App\Services;

use App\Models\Xp\Level;
use App\Models\Xp\XpField;
use App\Models\Xp\XpOption;
use Illuminate\Support\Facades\DB;

class XpService extends Service {
    /** What can be picked as a level reward, by type. */
    private $choices;

    /**
     * Saves the fields, their options and the levels, all together. Options and levels are saved in the
     * order given, and any that are left out are removed. Submissions keep the values they were sent with.
     *
     * @param array                 $data
     * @param \App\Models\User\User $user
     *
     * @return bool
     */
    public function updateXp($data, $user) {
        DB::beginTransaction();

        try {
            // This is the last thing on the form, so without it PHP has cut the form short (see max_input_vars)
            if (empty($data['complete'])) {
                throw new \Exception('Nothing was saved, as part of the form didn\'t arrive. Please reload the page and try again.');
            }

            foreach (XpField::form() as $field) {
                $posted = $data['fields'][$field->id] ?? null;
                if (!is_array($posted)) {
                    throw new \Exception('The settings for '.$field->name.' are missing. Please reload the page and try again.');
                }
                $field->update(['name' => $this->name($posted['name'] ?? null, 'Every field')]);

                $keep = [];
                $sort = 0;
                foreach ((array) ($posted['options'] ?? []) as $option) {
                    $values = [
                        'name' => $this->name($option['name'] ?? null, 'Every option in '.$field->name),
                        'xp'   => $this->xp($option['xp'] ?? null, 'Every option in '.$field->name),
                        'sort' => $sort++,
                    ];
                    $current = $field->options->firstWhere('id', $option['id'] ?? null);
                    if ($current) {
                        $current->update($values);
                    } else {
                        $current = XpOption::create($values + ['xp_field_id' => $field->id]);
                    }
                    $keep[] = $current->id;
                }
                if (!$keep) {
                    throw new \Exception($field->name.' needs at least one option.');
                }
                XpOption::where('xp_field_id', $field->id)->whereNotIn('id', $keep)->delete();
            }

            $levels = $this->readLevels($data['levels'] ?? []);
            if (!isset($levels[0])) {
                throw new \Exception('One level has to start at 0 XP, for characters who haven\'t earned any yet.');
            }
            if ($levels[0]['rewards']) {
                throw new \Exception($levels[0]['name'].' starts at 0 XP, so nobody levels up to it. Please move its rewards to another level.');
            }
            $this->saveLevels(Level::class, $levels);

            if (!$this->logAdminAction($user, 'Edited XP & Levels', 'Edited the XP values and levels')) {
                throw new \Exception('Failed to log admin action.');
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Checks a form's levels.
     *
     * @param mixed $rows
     *
     * @return array by the XP each one needs
     */
    protected function readLevels($rows) {
        $levels = [];
        foreach ((array) $rows as $level) {
            $xp = $this->xp($level['xp'] ?? null, 'Every level');
            if (isset($levels[$xp])) {
                throw new \Exception('Two levels can\'t need the same XP ('.$xp.').');
            }
            $name = $this->name($level['name'] ?? null, 'Every level');
            $levels[$xp] = [
                'id'      => (int) ($level['id'] ?? 0),
                'name'    => $name,
                'rewards' => $this->rewards($level['rewards'] ?? [], $name),
            ];
        }

        return $levels;
    }

    /**
     * Saves a set of levels, and removes any that were left out.
     *
     * @param string $class
     * @param array  $levels
     */
    protected function saveLevels($class, $levels) {
        // Levels are updated rather than replaced, as the log of rewards given points at them.
        // Their XP is moved out of the way first, so that two can swap without clashing.
        $class::whereNotIn('id', array_column($levels, 'id'))->delete();
        $class::query()->update(['xp' => DB::raw('id + 2000000000')]);
        foreach ($levels as $xp => $level) {
            $values = ['name' => $level['name'], 'xp' => $xp, 'rewards' => $level['rewards'] ?: null];
            $current = $class::find($level['id']);
            $current ? $current->update($values) : $class::create($values);
        }
    }

    /**
     * Checks a level's rewards.
     *
     * @param mixed  $rewards
     * @param string $level
     *
     * @return array
     */
    protected function rewards($rewards, $level) {
        $this->choices ??= Level::rewardChoices();
        $checked = [];
        foreach ((array) $rewards as $reward) {
            $type = $reward['type'] ?? null;
            $id = $reward['id'] ?? null;
            $quantity = $reward['quantity'] ?? null;
            if (!is_string($type) || !isset($this->choices[$type]) || !is_scalar($id) || !isset($this->choices[$type][(int) $id])) {
                throw new \Exception('Please choose what each reward for '.$level.' is.');
            }
            if (!is_scalar($quantity) || !ctype_digit((string) $quantity) || (int) $quantity < 1 || (int) $quantity > self::MAX_REWARD) {
                throw new \Exception('Each reward for '.$level.' needs a quantity from 1 to '.number_format(self::MAX_REWARD).'.');
            }
            $checked[] = ['type' => $type, 'id' => (int) $id, 'quantity' => (int) $quantity];
        }

        return $checked;
    }

    /**
     * Checks a name.
     *
     * @param mixed  $name
     * @param string $what
     *
     * @return string
     */
    private function name($name, $what) {
        $name = is_string($name) ? trim($name) : '';
        if ($name === '' || mb_strlen($name) > 100) {
            throw new \Exception($what.' needs a name of up to 100 characters.');
        }

        return $name;
    }

    /**
     * Checks an amount of XP.
     *
     * @param mixed  $xp
     * @param string $what
     *
     * @return int
     */
    private function xp($xp, $what) {
        if (!is_scalar($xp) || !ctype_digit((string) $xp) || (int) $xp > self::MAX_XP) {
            throw new \Exception($what.' needs XP as a whole number, from 0 to '.number_format(self::MAX_XP).'.');
        }

        return (int) $xp;
    }
    /*
    |--------------------------------------------------------------------------
    | XP Service
    |--------------------------------------------------------------------------
    |
    | Handles the settings on Data > XP & Levels: what each choice on the
    | gallery form is worth, and the levels. Giving XP is done by XpManager.
    |
    */

    /** The most XP a choice or a level can be set to. */
    public const MAX_XP = 1000000;

    /** The most of one reward a level can give. */
    public const MAX_REWARD = 100000;
}
