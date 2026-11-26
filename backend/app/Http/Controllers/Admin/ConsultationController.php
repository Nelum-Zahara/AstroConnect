<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    /**
     * Display a filterable list of all consultations.
     */
    public function index(Request $request): View
    {
        $query = Consultation::with(['user', 'astrologer'])
            ->withCount('messages');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
                $q->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                  ->orWhereHas('astrologer', fn ($a) => $a->where('name', 'like', "%{$search}%"));
            });
        }

        $consultations = $query->latest()->paginate(15)->withQueryString();

        $counts = [
            'all'       => Consultation::count(),
            'ongoing'   => Consultation::where('status', 'ongoing')->count(),
            'completed' => Consultation::where('status', 'completed')->count(),
            'pending'   => Consultation::where('status', 'pending')->count(),
            'cancelled' => Consultation::where('status', 'cancelled')->count(),
        ];

        return view('admin.consultations.index', compact('consultations', 'counts'));
    }

    /**
     * Display full consultation details, billing breakdown, and chat transcript.
     */
    public function show(Consultation $consultation): View
    {
        $consultation->load([
            'user',
            'astrologer',
            'messages' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
        ]);

        return view('admin.consultations.show', compact('consultation'));
    }

    /**
     * Force-cancel a pending or ongoing consultation.
     */
    public function cancel(Consultation $consultation): RedirectResponse
    {
        if (! in_array($consultation->status, ['pending', 'ongoing'], true)) {
            return back()->with('error', 'Only pending or ongoing consultations can be cancelled.');
        }

        $consultation->update([
            'status'   => 'cancelled',
            'ended_at' => now(),
        ]);

        return back()->with('success', "Consultation #{$consultation->id} has been cancelled.");
    }
}

