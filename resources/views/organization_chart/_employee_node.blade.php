<li class="org-chart-node">
    @php
        $initials = collect(preg_split('/\s+/', trim($employee->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_substr($part, 0, 1))
            ->implode('');
        $employmentStatus = $employee->employment_status ?: 'Unknown';
    @endphp
    <article class="org-person-card {{ $employmentStatus === 'Active' ? 'is-active' : 'is-inactive' }}">
        <div class="org-person-avatar">
            @if ($employee->profile_image)
                <img src="{{ route('employee-profile', $employee) }}" alt="{{ $employee->name }}">
            @else
                <span>{{ $initials ?: 'E' }}</span>
            @endif
            <i aria-hidden="true"></i>
        </div>
        <strong class="org-person-name">{{ $employee->name }}</strong>
        <span class="org-person-email">{{ $employee->email ?: $employee->employee_code }}</span>
        <span class="org-person-designation">{{ $employee->designationRecord?->name ?? 'Employee' }}</span>
        <small class="org-person-department">{{ $employee->departmentRecord?->name ?? 'Unassigned Department' }}</small>
        @if ($employee->reportsTo && (int) $employee->reportsTo->department_id !== (int) $employee->department_id)
            <small class="org-person-manager">Reports to {{ $employee->reportsTo->name }}</small>
        @endif
        <span class="org-person-status">{{ $employmentStatus }}</span>
    </article>
    @if ($employee->chartReports->isNotEmpty())
        <ul>
            @foreach ($employee->chartReports as $report)
                @include('organization_chart._employee_node', ['employee' => $report])
            @endforeach
        </ul>
    @endif
</li>
