<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Game;
use App\Http\Controllers\Controller;
use App\Services\GameSetup;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GameSettingController extends Controller {
    /**
     * Shows the numbers that pace the game.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.game.settings', ['sections' => config('lorekeeper.game.settings')]);
    }

    /**
     * Saves them.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postIndex(Request $request, UserService $service) {
        $fields = Game::fields();
        $data = $request->validate(
            collect($fields)->map(fn ($field) => ['required', 'integer', 'min:'.$field['min'], 'max:'.$field['max']])->all(),
            [],
            collect($fields)->map(fn ($field) => '"'.$field['name'].'"')->all()
        );

        foreach (config('lorekeeper.game.totals') as $total) {
            if (array_sum(array_intersect_key($data, array_flip($total['keys']))) > $total['max']) {
                flash($total['message'])->error();

                return redirect()->back()->withInput();
            }
        }

        DB::transaction(function () use ($data, $fields, $service) {
            foreach ($data as $key => $value) {
                $query = DB::table('site_settings')->where('key', $key);
                if ($query->exists()) {
                    $query->update(['value' => (int) $value]);
                } else {
                    DB::table('site_settings')->insert(['key' => $key, 'value' => (int) $value, 'description' => $fields[$key]['name'].'. Also on Admin > Game Settings.']);
                }
            }
            $service->logAdminAction(Auth::user(), 'Edited Game Settings', 'Edited the game settings');
        });
        flash('Game settings saved.')->success();

        return redirect()->back();
    }

    /**
     * Shows what the game still needs before players can do everything.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getSetup() {
        return view('admin.game.setup', ['checks' => GameSetup::checks()]);
    }
}
