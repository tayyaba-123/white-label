<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Contact::class);

        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tag' => ['nullable', 'integer'],
            'scope' => ['nullable', Rule::in(['mine', 'shared'])],
        ]);

        $contacts = Contact::query()
            ->visibleTo($user)
            ->search($filters['search'] ?? null)
            ->when($filters['tag'] ?? null, fn (Builder $q, $tagId) => $q->whereHas('tags', fn (Builder $t) => $t->whereKey($tagId)))
            ->when(($filters['scope'] ?? null) === 'mine', fn (Builder $q) => $q->where('user_id', $user->id))
            ->when(($filters['scope'] ?? null) === 'shared', fn (Builder $q) => $q->where('is_shared', true))
            ->with(['tags', 'owner'])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('tenant.contacts.index', [
            'contacts' => $contacts,
            'tags' => Tag::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Contact::class);

        return view('tenant.contacts.create', [
            'contact' => new Contact,
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Contact::class);

        $data = $this->validated($request);

        $contact = DB::transaction(function () use ($request, $data) {
            $contact = Contact::create($data + ['user_id' => $request->user()->id]);
            $this->syncTags($request, $contact);

            return $contact;
        });

        return redirect()->route('tenant.contacts.show', $contact)->with('status', 'Contact created.');
    }

    public function show(Contact $contact): View
    {
        $this->authorize('view', $contact);

        return view('tenant.contacts.show', [
            'contact' => $contact->load(['tags', 'owner', 'notes.author']),
        ]);
    }

    public function edit(Contact $contact): View
    {
        $this->authorize('update', $contact);

        return view('tenant.contacts.edit', [
            'contact' => $contact->load('tags'),
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $this->authorize('update', $contact);

        $data = $this->validated($request);

        if ($request->user()->cannot('share', $contact)) {
            unset($data['is_shared']);
        }

        DB::transaction(function () use ($request, $contact, $data) {
            $contact->update($data);
            $this->syncTags($request, $contact);
        });

        return redirect()->route('tenant.contacts.show', $contact)->with('status', 'Contact updated.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $this->authorize('delete', $contact);

        $contact->delete();

        return redirect()->route('tenant.contacts.index')->with('status', "{$contact->name} was deleted.");
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{5,40}$/'],
            'company' => ['nullable', 'string', 'max:255'],
            'is_shared' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', Rule::exists(Tag::class, 'id')],
            'new_tags' => ['nullable', 'string', 'max:255'],
        ], [
            'phone.regex' => 'The phone number may only contain digits, spaces and + ( ) - . characters.',
        ]);

        $data['is_shared'] = $request->boolean('is_shared');

        return collect($data)->only(['name', 'email', 'phone', 'company', 'is_shared'])->all();
    }

    protected function syncTags(Request $request, Contact $contact): void
    {
        $ids = collect($request->input('tag_ids', []))
            ->map(fn ($id) => (int) $id)
            ->merge(Tag::idsFromString($request->input('new_tags')))
            ->unique();

        $contact->tags()->sync($ids);
    }
}
