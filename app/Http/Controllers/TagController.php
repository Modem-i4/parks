<?php

namespace App\Http\Controllers;

use App\Enums\TagType;
use App\Models\Tag;
use App\Models\TagGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(Request $request, $type = null)
    {
        return Tag::visibleTo($request->user())
            ->with('group')
            ->when($type, fn ($query) => $query->whereIn('type', [$type, TagType::ALL]))
            ->orderByRaw('CASE WHEN type = ? THEN 0 ELSE 1 END', [TagType::ALL->value])
            ->orderBy('name')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['tag_group_id'] ??= TagGroup::visibleTo($request->user())->orderBy('id')->firstOrFail()->id;

        return Tag::create($data)->load('group');
    }

    public function update(Request $request, $id)
    {
        $tag = Tag::visibleTo($request->user())->findOrFail($id);
        $tag->update($this->validated($request));

        return $tag->load('group');
    }

    public function destroy(Request $request, $id)
    {
        Tag::visibleTo($request->user())->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(TagType::values())],
            'public' => ['sometimes', 'boolean'],
            'tag_group_id' => ['sometimes', 'required', 'integer', Rule::exists('tag_groups', 'id')->where(
                fn ($query) => $query->whereIn('id', TagGroup::visibleTo($request->user())->select('id'))
            )],
        ]);
    }
}
