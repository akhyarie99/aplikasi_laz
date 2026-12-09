<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Disbursement;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DisbursementController extends Controller
{
    public function index(): Response
    {
        $disbursements = Disbursement::with(['program.category', 'creator'])
            ->latest('disbursed_at')
            ->latest('id')
            ->paginate(15)
            ->through(fn (Disbursement $d) => [
                'id' => $d->id,
                'program_id' => $d->program_id,
                'program_code' => $d->program?->code,
                'program_title' => $d->program?->title,
                'category_name' => $d->program?->category?->name,
                'amount' => (int) $d->amount,
                'disbursed_at' => $d->disbursed_at?->toDateString(),
                'disbursed_at_formatted' => $d->disbursed_at?->translatedFormat('d M Y'),
                'description' => $d->description,
                'proof_url' => $d->proof_file_path ? asset('storage/' . $d->proof_file_path) : null,
                'creator_name' => $d->creator?->name ?? '-',
            ]);

        $programs = Program::with('category')->orderBy('title')->get(['id', 'code', 'title', 'category_id']);

        return Inertia::render('Admin/Disbursements/Index', [
            'disbursements' => $disbursements,
            'programs' => $programs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'amount' => ['required', 'integer', 'min:1000'],
            'disbursed_at' => ['required', 'date'],
            'description' => ['required', 'string'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $proofPath = null;
        if ($request->hasFile('proof_file')) {
            $proofPath = $request->file('proof_file')->store('disbursements', 'public');
        }

        Disbursement::create([
            'program_id' => $validated['program_id'],
            'amount' => (int) $validated['amount'],
            'disbursed_at' => $validated['disbursed_at'],
            'description' => $validated['description'],
            'proof_file_path' => $proofPath,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Data penyaluran dana berhasil dicatat.');
    }

    public function destroy(Disbursement $disbursement): RedirectResponse
    {
        if ($disbursement->proof_file_path) {
            Storage::disk('public')->delete($disbursement->proof_file_path);
        }

        $disbursement->delete();

        return back()->with('success', 'Data penyaluran berhasil dihapus.');
    }
}
