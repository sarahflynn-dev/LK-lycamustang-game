<?php

namespace App\Services;

use App\Models\Daily\Daily;
use App\Models\Daily\DailyReward;
use App\Models\Daily\DailyWheel;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class DailyService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Daily Service (Dailies extension by Cylunny)
    |--------------------------------------------------------------------------
    |
    | Handles the creation and editing of dailies.
    |
    */

    /**
     * Creates a daily. Its options, images and rewards are set on the edit page afterwards.
     *
     * @param array $data
     *
     * @return Daily|bool
     */
    public function createDaily($data) {
        DB::beginTransaction();

        try {
            $daily = Daily::create([
                'name'               => $data['name'],
                'type'               => $data['type'],
                'description'        => $data['description'] ?? null,
                'parsed_description' => isset($data['description']) ? parse($data['description']) : null,
                'fee'                => (int) ($data['fee'] ?? 0),
                'currency_id'        => $data['currency_id'] ?? null,
                'is_loop'            => 1,
                // Hidden until staff have set it up
                'is_active'          => 0,
            ]);
            if ($daily->type == 'Wheel') {
                DailyWheel::create(['daily_id' => $daily->id, 'size' => 400, 'segment_number' => 4, 'text_fontsize' => 18]);
            }

            return $this->commitReturn($daily);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Updates a daily.
     *
     * @param Daily $daily
     * @param array $data
     *
     * @return Daily|bool
     */
    public function updateDaily($daily, $data) {
        DB::beginTransaction();

        try {
            if (Daily::where('name', $data['name'])->where('id', '!=', $daily->id)->exists()) {
                throw new \Exception('The name has already been taken.');
            }
            if (isset($data['is_timed_daily']) && !empty($data['start_at']) && !empty($data['end_at']) && strtotime($data['end_at']) <= strtotime($data['start_at'])) {
                throw new \Exception('The end time must be after the start time.');
            }

            $wheel = $daily->type == 'Wheel' ? $this->updateWheel($data, $daily) : null;
            $data = $this->populateDailyData($data, $daily, $wheel);
            $data = $this->handleImages($data, $daily, $wheel);

            $daily->update(Arr::only($data, [
                'name', 'description', 'parsed_description', 'has_image', 'has_button_image', 'is_active', 'is_progressable', 'is_timed_daily', 'start_at', 'end_at',
                'daily_timeframe', 'progress_display', 'is_loop', 'is_streak', 'fee', 'currency_id',
            ]));
            $this->populateRewards($data, $daily);

            return $this->commitReturn($daily);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Deletes a daily, with its images, rewards and everyone's progress.
     *
     * @param Daily $daily
     *
     * @return bool
     */
    public function deleteDaily($daily) {
        DB::beginTransaction();

        try {
            if ($daily->has_image) {
                $this->deleteImage($daily->dailyImagePath, $daily->dailyImageFileName);
            }
            if ($daily->has_button_image) {
                $this->deleteImage($daily->dailyImagePath, $daily->buttonImageFileName);
            }
            if ($wheel = $daily->wheel) {
                foreach (['wheel' => 'wheelFileName', 'stopper' => 'stopperFileName', 'background' => 'backgroundFileName'] as $kind => $file) {
                    if ($wheel->{$kind.'_extension'}) {
                        $this->deleteImage($wheel->imagePath, $wheel->$file);
                    }
                }
                $wheel->delete();
            }
            $daily->rewards()->delete();
            $daily->timers()->delete();
            $daily->delete();

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Sorts the dailies.
     *
     * @param string $data comma-separated ids, top first
     *
     * @return bool
     */
    public function sortDaily($data) {
        DB::beginTransaction();

        try {
            // The list is shown highest sort first
            foreach (array_reverse(explode(',', $data)) as $key => $id) {
                Daily::where('id', $id)->update(['sort' => $key]);
            }

            return $this->commitReturn(true);
        } catch (\Exception $e) {
            $this->setError('error', $e->getMessage());
        }

        return $this->rollbackReturn(false);
    }

    /**
     * Fills in the daily's settings from the form.
     *
     * @param array           $data
     * @param Daily           $daily
     * @param DailyWheel|null $wheel
     *
     * @return array
     */
    private function populateDailyData($data, $daily, $wheel) {
        $data['parsed_description'] = !empty($data['description']) ? parse($data['description']) : null;
        $data['is_active'] = isset($data['is_active']);
        $data['is_streak'] = isset($data['is_streak']);
        $data['is_loop'] = isset($data['is_loop']) || $daily->type == 'Wheel';
        $data['is_timed_daily'] = isset($data['is_timed_daily']);
        $data['fee'] = (int) ($data['fee'] ?? 0);
        $data['currency_id'] = $data['currency_id'] ?? null;
        if (!$data['is_timed_daily']) {
            $data['start_at'] = null;
            $data['end_at'] = null;
        }
        // Progressable when the rewards use more than one step
        $steps = collect($data['step'] ?? [])->filter(fn ($step, $key) => !empty($data['rewardable_type'][$key]))->unique();
        $data['is_progressable'] = $steps->count() > 1;

        if (!empty($data['remove_image']) && $daily->has_image) {
            $data['has_image'] = 0;
            $this->deleteImage($daily->dailyImagePath, $daily->dailyImageFileName);
        }
        if (!empty($data['remove_button_image']) && $daily->has_button_image) {
            $data['has_button_image'] = 0;
            $this->deleteImage($daily->dailyImagePath, $daily->buttonImageFileName);
        }
        if ($wheel) {
            foreach (['wheel' => 'wheelFileName', 'stopper' => 'stopperFileName', 'background' => 'backgroundFileName'] as $kind => $file) {
                if (!empty($data['remove_'.$kind]) && $wheel->{$kind.'_extension'}) {
                    $this->deleteImage($wheel->imagePath, $wheel->$file);
                    $wheel->{$kind.'_extension'} = null;
                }
            }
            $wheel->save();
        }

        return $data;
    }

    /**
     * Replaces the daily's rewards with the ones in the form.
     *
     * @param array $data
     * @param Daily $daily
     */
    private function populateRewards($data, $daily) {
        $daily->rewards()->delete();
        foreach ($data['rewardable_type'] ?? [] as $key => $type) {
            if (!$type || !isset(DailyReward::TYPES[$type]) || empty($data['rewardable_id'][$key])) {
                continue;
            }
            DailyReward::create([
                'daily_id'        => $daily->id,
                'rewardable_type' => $type,
                'rewardable_id'   => $data['rewardable_id'][$key],
                'quantity'        => max(1, (int) ($data['quantity'][$key] ?? 1)),
                'step'            => max(0, (int) ($data['step'][$key] ?? 1)),
            ]);
        }
    }

    /**
     * Updates the wheel's look from the form.
     *
     * @param array $data
     * @param Daily $daily
     *
     * @return DailyWheel
     */
    private function updateWheel($data, $daily) {
        $wheel = $daily->wheel ?? DailyWheel::create(['daily_id' => $daily->id]);
        $segmentNumber = (int) ($data['segment_number'] ?? $wheel->segment_number ?: 4);

        $styles = [];
        for ($i = 0; $i < $segmentNumber; $i++) {
            $styles[] = [
                'fillStyle' => $data['segment_style']['color'][$i] ?? null,
                'text'      => $data['segment_style']['text'][$i] ?? null,
                'number'    => $i + 1,
            ];
        }

        $wheel->fill([
            'size'             => (int) ($data['size'] ?? $wheel->size ?: 400),
            'alignment'        => $data['alignment'] ?? $wheel->alignment ?? 'center',
            'segment_number'   => $segmentNumber,
            'segment_style'    => json_encode($styles),
            'text_orientation' => $data['text_orientation'] ?? $wheel->text_orientation ?? 'curved',
            'text_fontsize'    => (int) ($data['text_fontsize'] ?? $wheel->text_fontsize ?: 18),
        ])->save();

        return $wheel;
    }

    /**
     * Saves uploaded images.
     *
     * @param array           $data
     * @param Daily           $daily
     * @param DailyWheel|null $wheel
     *
     * @return array
     */
    private function handleImages($data, $daily, $wheel) {
        if (!empty($data['image'])) {
            $this->handleImage($data['image'], $daily->dailyImagePath, $daily->dailyImageFileName);
            $data['has_image'] = 1;
        }
        if ($daily->type == 'Button' && !empty($data['button_image'])) {
            $this->handleImage($data['button_image'], $daily->dailyImagePath, $daily->buttonImageFileName);
            $data['has_button_image'] = 1;
        }
        if ($wheel) {
            foreach (['wheel' => 'wheelFileName', 'stopper' => 'stopperFileName', 'background' => 'backgroundFileName'] as $kind => $file) {
                if (!empty($data[$kind.'_image'])) {
                    if ($wheel->{$kind.'_extension'}) {
                        $this->deleteImage($wheel->imagePath, $wheel->$file);
                    }
                    // Use the extension the file's contents show, never the uploaded name's
                    $extension = strtolower((string) $data[$kind.'_image']->guessExtension());
                    if (!in_array($extension, ['png', 'jpg', 'jpeg'])) {
                        throw new \Exception('The '.$kind.' image must be a PNG or JPG.');
                    }
                    $wheel->{$kind.'_extension'} = $extension;
                    $this->handleImage($data[$kind.'_image'], $wheel->imagePath, $wheel->$file);
                }
            }
            $wheel->save();
        }

        return $data;
    }
}
