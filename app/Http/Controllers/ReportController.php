<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A signed-in user reports a listing or a person. Admins review reports on /admin/reports. */
class ReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target_type' => ['required', Rule::in(['car', 'user'])],
            'target_id' => ['required', 'integer'],
            'reason' => ['required', Rule::in(array_keys(Report::REASONS))],
            'details' => ['nullable', 'string', 'max:1000', 'required_if:reason,other'],
        ], [
            'details.required_if' => 'Tell us what is wrong.',
        ]);

        $target = $data['target_type'] === 'car' ? Car::findOrFail($data['target_id']) : User::findOrFail($data['target_id']);
        $reporter = $request->user();

        $ownerId = $target instanceof Car ? $target->user_id : $target->id;
        abort_if($ownerId === $reporter->id, 403, "You can't report yourself.");

        // One open report per person per target: a second submission updates the first.
        $report = Report::query()->open()
            ->where('reporter_id', $reporter->id)
            ->where('reportable_type', $target->getMorphClass())
            ->where('reportable_id', $target->getKey())
            ->first() ?? new Report;

        $report->fill(['reason' => $data['reason'], 'details' => $data['details'] ?? null]);
        $report->reporter()->associate($reporter);
        $report->reportable()->associate($target);
        $report->status = Report::OPEN;
        $report->save();

        return back()->with('report_status', 'Thanks. Our team will review your report.');
    }
}
