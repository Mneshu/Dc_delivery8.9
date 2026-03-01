@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Earnings Management</h3>
                    <div class="card-tools">
                        <a href="{{ route('earnings.export') }}?start_date={{ date('Y-m-d', strtotime('-30 days')) }}&end_date={{ date('Y-m-d') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-download"></i> Export Report
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Stats -->
                    <div class="row">
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-info">
                                <div class="inner">
                                    <h3>${{ number_format($totalEarnings ?? 0, 2) }}</h3>
                                    <p>Total Earnings</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-dollar-sign"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-success">
                                <div class="inner">
                                    <h3>${{ number_format($todayEarnings ?? 0, 2) }}</h3>
                                    <p>Today's Earnings</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-warning">
                                <div class="inner">
                                    <h3>${{ number_format($pendingEarnings ?? 0, 2) }}</h3>
                                    <p>Pending Earnings</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-6">
                            <div class="small-box bg-primary">
                                <div class="inner">
                                    <h3>${{ number_format($completedEarnings ?? 0, 2) }}</h3>
                                    <p>Completed Earnings</p>
                                </div>
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Earnings Table -->
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Restaurant</th>
                                <th>Amount</th>
                                <th>Commission</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($earnings ?? [] as $earning)
                            <tr>
                                <td>{{ $earning['id'] }}</td>
                                <td>{{ $earning['data']['restaurant_name'] ?? 'N/A' }}</td>
                                <td>${{ number_format($earning['data']['amount'] ?? 0, 2) }}</td>
                                <td>{{ $earning['data']['commission_rate'] ?? 0 }}%</td>
                                <td>
                                    <span class="badge badge-{{ $earning['data']['status'] == 'completed' ? 'success' : ($earning['data']['status'] == 'pending' ? 'warning' : 'secondary') }}">
                                        {{ ucfirst($earning['data']['status'] ?? 'pending') }}
                                    </span>
                                </td>
                                <td>{{ $earning['data']['created_at'] ?? 'N/A' }}</td>
                                <td>
                                    <a href="{{ route('earnings.show', $earning['id']) }}" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('earnings.edit', $earning['id']) }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center">No earnings found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection