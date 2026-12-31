<?php

namespace App\Services;

use App\Models\StaffAlert;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class StaffAlertService extends Service {
    /*
    |--------------------------------------------------------------------------
    | Staff Alert Service
    |--------------------------------------------------------------------------
    |
    | Tells staff when something new is waiting for approval, by email or through
    | the ntfy phone app. ntfy is an outside service, and anyone who knows a
    | channel's name can read it, so alerts only say what kind of thing is waiting.
    |
    */

    /**
     * Gets a staff member's alert settings, or new ones that are switched off.
     *
     * @param \App\Models\User\User $user
     *
     * @return StaffAlert
     */
    public function settings($user) {
        return StaffAlert::firstOrNew(['user_id' => $user->id], ['is_phone' => false, 'phone_topic' => 'lyca-'.Str::lower(Str::random(32))]);
    }

    /**
     * Saves a staff member's alert settings.
     *
     * @param array                 $data email, is_phone, kinds, phone_topic
     * @param \App\Models\User\User $user
     *
     * @return StaffAlert
     */
    public function save($data, $user) {
        $alert = $this->settings($user);
        // The channel's name is ours, and only accepted back if it's one we could have made
        if (!$alert->exists && preg_match('/^lyca-[a-z0-9]{32}$/', $data['phone_topic'] ?? '')) {
            $alert->phone_topic = $data['phone_topic'];
        }
        $kinds = array_values(array_intersect($data['kinds'] ?? [], ApprovalQueue::kinds($user)->keys()->all()));
        $alert->fill([
            'email'      => $data['email'] ?? null,
            'is_phone'   => !empty($data['is_phone']),
            'kinds'      => $kinds,
            // Only what comes in from now on is sent
            'seen'       => ApprovalQueue::waitingIds($user),
            'last_error' => null,
            'retry_at'   => null,
        ])->save();

        return $alert;
    }

    /**
     * Sends each staff member one alert about everything that's new since the last check.
     *
     * @return int how many alerts were sent
     */
    public function sendNew() {
        $sent = 0;
        foreach (StaffAlert::where(fn ($query) => $query->whereNotNull('email')->orWhere('is_phone', 1))->with('user')->get() as $alert) {
            $user = $alert->user;
            if (!$user || $user->is_banned || $user->is_deactivated || !$user->isStaff || $alert->retry_at?->isFuture()) {
                continue;
            }

            $waiting = ApprovalQueue::waitingIds($user);
            $lines = [];
            foreach (ApprovalQueue::kinds($user) as $key => $kind) {
                $new = count(array_diff($waiting[$key], $alert->seen[$key] ?? []));
                if ($new && in_array($key, $alert->kinds ?? [])) {
                    $lines[] = $kind['title'].': '.$new.' new';
                }
            }
            if ($lines) {
                $error = $this->send($alert, 'New approvals waiting', implode("\n", $lines));
                if ($error) {
                    // Tried again later, so nothing is missed
                    $alert->update(['last_error' => $error, 'retry_at' => now()->addMinutes(10)]);
                    continue;
                }
                $sent++;
            }
            if ($lines || $waiting != $alert->seen) {
                $alert->update(['seen' => $waiting, 'last_error' => $lines ? null : $alert->last_error, 'retry_at' => null]);
            }
        }

        return $sent;
    }

    /**
     * Sends an alert to everywhere a staff member chose.
     *
     * @param StaffAlert $alert
     * @param string     $title
     * @param string     $text
     * @param bool       $isStrict whether one failure counts, even if another way worked
     *
     * @return string|null what went wrong, or null if it was sent
     */
    public function send($alert, $title, $text, $isStrict = false) {
        $errors = [];
        $url = url('admin/queue');
        if ($alert->email) {
            try {
                Mail::raw($text."\n\n".$url, fn ($mail) => $mail->to($alert->email)->subject(config('app.name').': '.$title));
            } catch (\Throwable $e) {
                Log::warning('Staff alert email failed: '.$e->getMessage());
                $errors[] = 'The email couldn\'t be sent.';
            }
        }
        if ($alert->is_phone) {
            try {
                Http::timeout(10)->post(config('services.ntfy.url'), [
                    'topic' => $alert->phone_topic, 'title' => $title, 'message' => $text, 'click' => $url, 'tags' => ['horse'],
                ])->throw();
            } catch (\Throwable $e) {
                Log::warning('Staff phone alert failed: '.$e->getMessage());
                $errors[] = 'The phone alert couldn\'t be sent.';
            }
        }

        // If one way worked, trying again would send it twice
        $ways = ($alert->email ? 1 : 0) + ($alert->is_phone ? 1 : 0);

        return $errors && ($isStrict || count($errors) == $ways) ? implode(' ', $errors) : null;
    }
}
