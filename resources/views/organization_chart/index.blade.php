@extends('layouts.master')

@section('content')
<div class="toolbar">
    <div class="container-fluid d-flex flex-stack">
        <div>
            <h1 class="fs-3 fw-bolder mb-1">Organization Chart</h1>
            <small class="text-muted">Visual hierarchy of your organization</small>
        </div>
    </div>
</div>

<div class="container-fluid py-5">
    <div class="org-chart-summary">
        <span class="org-summary-members">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 19v-1a6 6 0 0 1 12 0v1H3Zm13-8a3 3 0 1 0-1-5.8M18 14a5 5 0 0 1 3 4.5v.5h-3"/></svg>
            {{ $memberCount }} {{ \Illuminate\Support\Str::plural('Member', $memberCount) }}
        </span>
        <span class="org-summary-status"><i class="is-active"></i>{{ $activeCount }} Active</span>
        <span class="org-summary-status"><i class="is-inactive"></i>{{ $inactiveCount }} Inactive</span>
        <span class="org-summary-status">{{ $departmentCount }} Departments</span>
    </div>

    <section class="org-chart-panel" aria-label="Organization hierarchy">
        @if ($memberCount === 0)
            <div class="org-chart-empty">
                <strong>No employees to display</strong>
                <p>Add employee records to see the department-wise organization chart.</p>
                <a href="{{ route('add-employee') }}" class="btn btn-success btn-sm">Add Employee</a>
            </div>
        @else
            <div class="org-chart-scroll">
                <ul class="org-tree">
                    <li class="org-chart-node">
                        <article class="org-company-card">
                            <span class="org-company-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M4 21V5l8-3v19M4 21h16V9l-8-4M8 8h1m-1 4h1m-1 4h1m7-3h1m-1 4h1m-6 4v-4h3v4"/></svg>
                            </span>
                            <strong>{{ $companyName }}</strong>
                            <small>Organization</small>
                        </article>
                        @if ($departments->isNotEmpty())
                            <ul>
                                @foreach ($departments as $department)
                                    <li class="org-chart-node">
                                        <article class="org-department-card">
                                            <span class="org-department-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24"><path d="M3 21V5h11v16M14 9h7v12M7 9h3m-3 4h3m-3 4h3m8-4h1m-1 4h1M1 21h22"/></svg>
                                            </span>
                                            <strong>{{ $department['name'] }}</strong>
                                            <small>Department</small>
                                            <span>{{ $department['memberCount'] }} {{ \Illuminate\Support\Str::plural('Member', $department['memberCount']) }}</span>
                                        </article>
                                        @if ($department['employees']->isNotEmpty())
                                            <ul>
                                                @foreach ($department['employees'] as $employee)
                                                    @include('organization_chart._employee_node', ['employee' => $employee])
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                </ul>
            </div>
        @endif
    </section>
</div>
@endsection
