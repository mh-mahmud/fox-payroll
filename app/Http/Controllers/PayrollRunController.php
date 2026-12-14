<?php

namespace App\Http\Controllers;

use App\Models\PayrollRun;
use App\Services\PayrollRunProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PayrollRunController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'status' => ['nullable', Rule::in(PayrollRun::STATUSES)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $query = $this->filteredRuns($filters, $month, $year);
        $countFilters = $filters;
        unset($countFilters['status']);
        $countQuery = $this->filteredRuns($countFilters, $month, $year);
        $counts = ['All' => (clone $countQuery)->count()];
        foreach (PayrollRun::STATUSES as $status) {
            $counts[$status] = (clone $countQuery)->where('status', $status)->count();
        }

        return view('payroll_runs.index', [
            'runs' => $query->latest('period_start')->latest('id')->paginate(10)->withQueryString(),
            'counts' => $counts,
            'statusFilter' => $filters['status'] ?? 'All',
            'month' => $month,
            'year' => $year,
            'years' => range(now()->year - 2, now()->year + 1),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'frequency' => ['required', Rule::in(['Monthly', 'Bi-weekly', 'Weekly', 'Custom'])],
            'pay_period_start' => ['required', 'date_format:Y-m-d'],
            'pay_period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:pay_period_start'],
            'pay_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $run = PayrollRun::create([
            'title' => $validated['title'],
            'frequency' => $validated['frequency'],
            'period_start' => $validated['pay_period_start'],
            'period_end' => $validated['pay_period_end'],
            'pay_date' => $validated['pay_date'],
            'notes' => $validated['notes'] ?? null,
            'status' => 'Draft',
        ]);

        return redirect()->route('payroll-runs.show', $run)
            ->with('success', 'Payroll run created as a draft. Review the details and process it to calculate employee pay.');
    }

    public function show(PayrollRun $payrollRun)
    {
        $payrollRun->load(['entries.payslip']);

        return view('payroll_runs.show', ['run' => $payrollRun]);
    }

    public function process(PayrollRun $payrollRun, PayrollRunProcessor $processor)
    {
        $run = $processor->process($payrollRun);

        return redirect()->route('payroll-runs.show', $run)
            ->with('success', 'Payroll run processed successfully.');
    }

    public function generatePayslips(PayrollRun $payrollRun, PayrollRunProcessor $processor)
    {
        $count = $processor->generatePayslips($payrollRun);

        return redirect()->route('payslips.index', [
            'month' => $payrollRun->period_start->month,
            'year' => $payrollRun->period_start->year,
        ])->with('success', "{$count} payslips generated successfully.");
    }

    public function cancel(PayrollRun $payrollRun)
    {
        abort_unless($payrollRun->status === 'Draft', 422, 'Only draft payroll runs can be cancelled.');
        $payrollRun->update(['status' => 'Cancelled']);

        return redirect()->route('payroll-runs.index')
            ->with('success', 'Payroll run cancelled.');
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:191'],
            'status' => ['nullable', Rule::in(PayrollRun::STATUSES)],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);
        $runs = $this->filteredRuns($filters, $month, $year)->latest('period_start')->get();

        return response()->streamDownload(function () use ($runs) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Title', 'Frequency', 'Pay Period Start', 'Pay Period End', 'Pay Date', 'Employees', 'Gross Pay', 'Deductions', 'Net Pay', 'Status']);
            foreach ($runs as $run) {
                fputcsv($output, [
                    $this->safeCsvValue($run->title),
                    $run->frequency,
                    $run->period_start->toDateString(),
                    $run->period_end->toDateString(),
                    $run->pay_date->toDateString(),
                    $run->employee_count,
                    $run->gross_pay,
                    $run->total_deductions,
                    $run->net_pay,
                    $run->status,
                ]);
            }
            fclose($output);
        }, "payroll-runs-{$year}-".str_pad((string) $month, 2, '0', STR_PAD_LEFT).'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Title', 'Frequency', 'Pay Period Start', 'Pay Period End', 'Pay Date', 'Notes']);
            fclose($output);
        }, 'payroll-run-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request)
    {
        $validatedRequest = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);
        $handle = fopen($validatedRequest['file']->getRealPath(), 'r');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'The uploaded CSV file could not be opened.',
            ]);
        }

        $expectedHeaders = ['Title', 'Frequency', 'Pay Period Start', 'Pay Period End', 'Pay Date', 'Notes'];
        $rows = [];
        $errors = [];

        try {
            $headers = fgetcsv($handle, 0, ',', '"', '');
            if ($headers === false) {
                throw ValidationException::withMessages(['file' => 'The uploaded CSV file is empty.']);
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            if (array_map('trim', $headers) !== $expectedHeaders) {
                throw ValidationException::withMessages([
                    'file' => 'CSV headers must be: '.implode(', ', $expectedHeaders).'.',
                ]);
            }

            $line = 1;
            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                    continue;
                }
                if (count($values) !== count($expectedHeaders)) {
                    $errors[] = "Row {$line} must contain exactly six columns.";

                    continue;
                }
                if (count($rows) + count($errors) >= 500) {
                    $errors[] = 'A maximum of 500 payroll runs can be imported at once.';
                    break;
                }

                $row = array_combine([
                    'title',
                    'frequency',
                    'pay_period_start',
                    'pay_period_end',
                    'pay_date',
                    'notes',
                ], array_map(fn ($value) => trim((string) $value), $values));
                $validator = Validator::make($row, [
                    'title' => ['required', 'string', 'max:191'],
                    'frequency' => ['required', Rule::in(['Monthly', 'Bi-weekly', 'Weekly', 'Custom'])],
                    'pay_period_start' => ['required', 'date_format:Y-m-d'],
                    'pay_period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:pay_period_start'],
                    'pay_date' => ['required', 'date_format:Y-m-d'],
                    'notes' => ['nullable', 'string', 'max:2000'],
                ]);
                if ($validator->fails()) {
                    $errors[] = "Row {$line}: ".implode(' ', $validator->errors()->all());

                    continue;
                }
                $rows[] = $validator->validated();
            }
        } finally {
            fclose($handle);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'The CSV file does not contain any payroll runs.']);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                PayrollRun::create([
                    'title' => $row['title'],
                    'frequency' => $row['frequency'],
                    'period_start' => $row['pay_period_start'],
                    'period_end' => $row['pay_period_end'],
                    'pay_date' => $row['pay_date'],
                    'notes' => $row['notes'] ?: null,
                    'status' => 'Draft',
                ]);
            }
        });

        return redirect()->route('payroll-runs.index')
            ->with('success', count($rows).' draft payroll runs imported successfully.');
    }

    private function filteredRuns(array $filters, int $month, int $year)
    {
        return PayrollRun::query()
            ->whereMonth('period_start', $month)
            ->whereYear('period_start', $year)
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
