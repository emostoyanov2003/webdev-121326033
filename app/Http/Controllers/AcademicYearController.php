<?php

namespace App\Http\Controllers;

use App\Support\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AcademicYearController extends Controller
{
    public function update(Request $request)
    {
        return $this->updateForSystem($request, 'english');
    }


    private function updateForSystem(Request $request, string $system)
    {
        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/'],
        ], [
            'academic_year.required' => 'Моля, изберете учебна година.',
            'academic_year.regex' => 'Невалиден формат на учебната година.',
        ]);

        $academicYear = $validated['academic_year'];

        if (!AcademicYear::isValidLabel($academicYear)) {
            throw ValidationException::withMessages([
                'academic_year' => 'Невалидна учебна година.',
            ]);
        }

        // Активна учебна година.
        $request->session()->put(AcademicYear::SESSION_KEY, $academicYear);
        $request->session()->put(AcademicYear::SESSION_PREFIX . $system, $academicYear);

        return redirect()->back()->with(
            'success',
            'Активна учебна година: ' . AcademicYear::displayLabel($academicYear) .
            ' (' . AcademicYear::periodText($academicYear) . ').'
        );
    }
}
