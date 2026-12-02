<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function store(Request $request, Contact $contact): RedirectResponse
    {
        $this->authorize('create', [Note::class, $contact]);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $contact->notes()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('status', 'Note added.');
    }

    public function destroy(Contact $contact, Note $note): RedirectResponse
    {
        $this->authorize('view', $contact);
        $this->authorize('delete', $note);

        $note->delete();

        return back()->with('status', 'Note deleted.');
    }
}
