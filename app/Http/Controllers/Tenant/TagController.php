<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tag::class);

        $user = $request->user();

        return view('tenant.tags.index', [
            // Counts only include contacts the current user can see.
            'tags' => Tag::query()
                ->withCount(['contacts' => fn (Builder $q) => $q->visibleTo($user)])
                ->orderBy('name')
                ->get(),
            'visibleContacts' => Contact::visibleTo($user)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Tag::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique(Tag::class)],
        ]);

        Tag::create($data);

        return back()->with('status', "Tag \"{$data['name']}\" created.");
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $this->authorize('update', $tag);

        $tag->update($request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique(Tag::class)->ignore($tag)],
        ]));

        return back()->with('status', 'Tag renamed.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);

        $tag->delete();

        return back()->with('status', "Tag \"{$tag->name}\" deleted.");
    }
}
