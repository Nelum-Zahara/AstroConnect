<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Astrologer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AstrologerController extends Controller
{
    /**
     * Display a paginated listing of astrologers with filters.
     */
    public function index(Request $request): View
    {
        $query = Astrologer::query();

        // Search filter
        if ($request->filled('search')) {
            $query->search($request->string('search'));
        }

        // Status filter (online, busy, offline)
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        // Verification filter (1 = verified, 0 = pending)
        if ($request->filled('verified')) {
            $query->where('is_verified', $request->boolean('verified'));
        }

        // Specialty filter
        if ($request->filled('specialty')) {
            $query->whereJsonContains('specialties', $request->string('specialty'));
        }

        $astrologers = $query->latest()->paginate(10)->withQueryString();

        // Status summary counts for filter tabs
        $counts = [
            'all'      => Astrologer::count(),
            'online'   => Astrologer::where('status', 'online')->count(),
            'busy'     => Astrologer::where('status', 'busy')->count(),
            'offline'  => Astrologer::where('status', 'offline')->count(),
            'pending'  => Astrologer::where('is_verified', false)->count(),
        ];

        return view('admin.astrologers.index', compact('astrologers', 'counts'));
    }

    /**
     * Show the form for creating a new astrologer.
     */
    public function create(): View
    {
        $availableSpecialties = Astrologer::availableSpecialties();
        $availableLanguages   = Astrologer::availableLanguages();

        return view('admin.astrologers.create', compact('availableSpecialties', 'availableLanguages'));
    }

    /**
     * Store a newly created astrologer in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'email'                => ['required', 'email', 'unique:astrologers,email'],
            'phone'                => ['nullable', 'string', 'max:20'],
            'gender'               => ['required', Rule::in(['male', 'female', 'other'])],
            'experience_years'     => ['required', 'integer', 'min:0', 'max:80'],
            'per_minute_chat_rate' => ['required', 'numeric', 'min:1'],
            'per_minute_call_rate' => ['required', 'numeric', 'min:1'],
            'specialties'          => ['nullable', 'array'],
            'languages'            => ['nullable', 'array'],
            'bio'                  => ['nullable', 'string', 'max:2000'],
            'is_verified'          => ['nullable', 'boolean'],
            'status'               => ['required', Rule::in(['online', 'busy', 'offline'])],
        ]);

        $validated['is_verified'] = $request->boolean('is_verified');

        Astrologer::create($validated);

        return redirect()->route('admin.astrologers.index')
            ->with('success', "Astrologer '{$validated['name']}' has been registered successfully.");
    }

    /**
     * Display the specified astrologer profile.
     */
    public function show(Astrologer $astrologer): View
    {
        return view('admin.astrologers.show', compact('astrologer'));
    }

    /**
     * Show the form for editing the specified astrologer.
     */
    public function edit(Astrologer $astrologer): View
    {
        $availableSpecialties = Astrologer::availableSpecialties();
        $availableLanguages   = Astrologer::availableLanguages();

        return view('admin.astrologers.edit', compact('astrologer', 'availableSpecialties', 'availableLanguages'));
    }

    /**
     * Update the specified astrologer in storage.
     */
    public function update(Request $request, Astrologer $astrologer): RedirectResponse
    {
        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'email'                => ['required', 'email', Rule::unique('astrologers')->ignore($astrologer->id)],
            'phone'                => ['nullable', 'string', 'max:20'],
            'gender'               => ['required', Rule::in(['male', 'female', 'other'])],
            'experience_years'     => ['required', 'integer', 'min:0', 'max:80'],
            'per_minute_chat_rate' => ['required', 'numeric', 'min:1'],
            'per_minute_call_rate' => ['required', 'numeric', 'min:1'],
            'specialties'          => ['nullable', 'array'],
            'languages'            => ['nullable', 'array'],
            'bio'                  => ['nullable', 'string', 'max:2000'],
            'is_verified'          => ['nullable', 'boolean'],
            'status'               => ['required', Rule::in(['online', 'busy', 'offline'])],
        ]);

        $validated['is_verified'] = $request->boolean('is_verified');

        $astrologer->update($validated);

        return redirect()->route('admin.astrologers.index')
            ->with('success', "Profile for '{$astrologer->name}' updated successfully.");
    }

    /**
     * Remove the specified astrologer from storage.
     */
    public function destroy(Astrologer $astrologer): RedirectResponse
    {
        if ($astrologer->consultations()->where('status', 'ongoing')->exists()) {
            return back()->with('error', "Cannot remove '{$astrologer->name}' while they have an ongoing consultation.");
        }

        $name = $astrologer->name;
        $astrologer->update(['status' => 'offline']);
        $astrologer->delete();

        return redirect()->route('admin.astrologers.index')
            ->with('success', "Astrologer '{$name}' has been archived.");
    }

    /**
     * 1-Click Verification Toggle (Approve / Unapprove).
     */
    public function toggleVerify(Astrologer $astrologer): RedirectResponse
    {
        $astrologer->is_verified = ! $astrologer->is_verified;
        $astrologer->save();

        $state = $astrologer->is_verified ? 'verified & approved' : 'marked as pending approval';

        return back()->with('success', "Astrologer '{$astrologer->name}' is now {$state}.");
    }

    /**
     * Quick status update (online, busy, offline).
     */
    public function updateStatus(Request $request, Astrologer $astrologer): RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::in(['online', 'busy', 'offline'])],
        ]);

        $astrologer->status = $request->string('status');
        $astrologer->save();

        return back()->with('success', "Status of '{$astrologer->name}' changed to " . ucfirst($astrologer->status) . ".");
    }
}

