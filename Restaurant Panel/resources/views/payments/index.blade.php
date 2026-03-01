@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Payments Management</h3>
                </div>
                <div class="card-body">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Transaction ID</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments ?? [] as $payment)
                            <tr>
                                <td>{{ $payment['id'] }}</td>
                                <td>{{ $payment['data']['transaction_id'] ?? 'N/A' }}</td>
                                <td>${{ number_format($payment['data']['amount'] ?? 0, 2) }}</td>
                                <td>{{ ucfirst($payment['data']['payment_method'] ?? 'N/A') }}</td>
                                <td>
                                    <span class="badge badge-{{ $payment['data']['status'] == 'completed' ? 'success' : ($payment['data']['status'] == 'pending' ? 'warning' : 'danger') }}">
                                        {{ ucfirst($payment['data']['status'] ?? 'pending') }}
                                    </span>
                                </td>
                                <td>{{ $payment['data']['created_at'] ?? 'N/A' }}</td>
                                <td>
                                    <a href="{{ route('payments.show', $payment['id']) }}" class="btn btn-info btn-sm">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('payments.edit', $payment['id']) }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center">No payments found</td>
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