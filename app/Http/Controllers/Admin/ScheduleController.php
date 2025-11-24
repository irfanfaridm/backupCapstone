<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Models\Schedule;
use App\Services\Scheduler\ConstraintScheduler;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index()
    {
        return view('admin.schedule.index');
    }

    public function generate(Request $request, ConstraintScheduler $scheduler)
    {
        $request->validate([
            'semester_type' => ['required', 'in:ganjil,genap']
        ]);

        $semesterType = $request->input('semester_type');
        $result = $scheduler->generate($semesterType);
        $result['semester_type'] = $semesterType;
        return redirect()->route('admin.schedule.index')->with('result', $result);
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();
        return redirect()->route('admin.schedule.index')->with('success', 'Jadwal berhasil dihapus');
    }
}



