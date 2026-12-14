<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Payslip;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PayslipController extends Controller
{
    public function index(Request $request)
    {
        return $this->renderIndex($request);
    }

    public function show(Request $request, Payslip $payslip)
    {
        $payslip->load(['runEntry.run', 'runEntry.employee']);

        return $this->renderIndex($request, $payslip);
    }

    public function download(Payslip $payslip)
    {
        $payslip->load('runEntry.run');
        $pdf = Pdf::loadView('payslips.pdf', ['payslip' => $payslip])->setPaper('a4');
        $pdfContents = $pdf->output();
        $payslip->update([
            'status' => 'Downloaded',
            'downloaded_at' => now(),
        ]);

        $employeeName = $payslip->runEntry->employee_name;
        $period = $payslip->runEntry->run->period_start->format('Y-m');
        $filename = 'payslip-'.Str::slug($employeeName).'-'.$period.'.pdf';

        return response()->streamDownload(function () use ($pdfContents) {
            echo $pdfContents;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    private function renderIndex(Request $request, ?Payslip $selectedPayslip = null)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'status' => ['nullable', Rule::in(Payslip::STATUSES)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $query = $this->filteredPayslips($filters, $month, $year);
        $countFilters = $filters;
        unset($countFilters['status']);
        $countQuery = $this->filteredPayslips($countFilters, $month, $year);
        $counts = ['All' => (clone $countQuery)->count()];
        foreach (Payslip::STATUSES as $status) {
            $counts[$status] = (clone $countQuery)->where('status', $status)->count();
        }
        $selectedPayslip?->loadMissing(['runEntry.run', 'runEntry.employee']);

        return view('payslips.index', [
            'payslips' => $query->with('runEntry.employee')->latest('generated_at')->paginate(10)->withQueryString(),
            'employees' => Employee::query()->orderBy('name')->get(['id', 'name']),
            'counts' => $counts,
            'statusFilter' => $filters['status'] ?? 'All',
            'filters' => $filters,
            'month' => $month,
            'year' => $year,
            'years' => range(now()->year - 2, now()->year + 1),
            'selectedPayslip' => $selectedPayslip,
        ]);
    }

    private function filteredPayslips(array $filters, int $month, int $year)
    {
        return Payslip::query()
            ->with('runEntry.run')
            ->whereHas('runEntry.run', fn ($query) => $query->whereMonth('period_start', $month)->whereYear('period_start', $year))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->whereHas('runEntry', fn ($entries) => $entries
                    ->where('employee_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%"));
            })
            ->when($filters['employee_id'] ?? null, fn ($query, $employeeId) => $query->where('employee_id', $employeeId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
    }
}
