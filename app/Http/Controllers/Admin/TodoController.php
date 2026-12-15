<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TodoItem;
use Illuminate\Http\Request;

class TodoController extends Controller {
    /**
     * Shows the to-do management page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function getIndex() {
        return view('admin.todos', ['todos' => TodoItem::orderBy('completed')->orderBy('id')->get()]);
    }

    /**
     * Adds a to-do.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postCreate(Request $request) {
        $data = $request->validate(['title' => 'required|string|max:200']);
        TodoItem::create($data);
        flash('To-do added successfully.')->success();

        return redirect()->back();
    }

    /**
     * Switches a to-do between completed and not completed.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postToggle($id) {
        $todo = TodoItem::findOrFail($id);
        $todo->update(['completed' => !$todo->completed]);
        flash('To-do updated successfully.')->success();

        return redirect()->back();
    }

    /**
     * Deletes a to-do.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postDelete($id) {
        TodoItem::findOrFail($id)->delete();
        flash('To-do deleted successfully.')->success();

        return redirect()->back();
    }
}
