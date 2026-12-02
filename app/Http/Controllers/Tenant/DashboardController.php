<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactImport;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'Contacts you can see' => Contact::visibleTo($user)->count(),
            'Your contacts' => Contact::where('user_id', $user->id)->count(),
            'Shared contacts' => Contact::where('is_shared', true)->count(),
            'Tags' => Tag::count(),
        ];

        if ($user->can('viewAny', User::class)) {
            $stats['Users'] = User::count();
        }

        return view('tenant.dashboard', [
            'stats' => $stats,
            'recentContacts' => Contact::visibleTo($user)->with('tags')->latest()->limit(5)->get(),
            'recentImports' => ContactImport::query()
                ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
