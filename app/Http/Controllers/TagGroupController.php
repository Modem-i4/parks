<?php

namespace App\Http\Controllers;

use App\Models\TagGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TagGroupController extends Controller
{
    public function index(Request $request)
    {
        return TagGroup::visibleTo($request->user())->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        return TagGroup::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'public' => ['required', 'boolean'],
        ]));
    }

    public function update(Request $request, TagGroup $tagGroup)
    {
        $tagGroup->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'public' => ['required', 'boolean'],
        ]));

        return $tagGroup;
    }

    public function destroy(TagGroup $tagGroup)
    {
        DB::transaction(function () use ($tagGroup) {
            $groups = TagGroup::orderBy('id')->lockForUpdate()->get();
            if ($groups->count() === 1) {
                throw ValidationException::withMessages(['group' => 'Потрібно залишити хоча б одну групу тегів.']);
            }
            if ($tagGroup->tags()->exists()) {
                throw ValidationException::withMessages(['group' => 'Щоб видалити категорію, спершу видаліть усі елементи.']);
            }
            $tagGroup->delete();
        });

        return response()->noContent();
    }
}
