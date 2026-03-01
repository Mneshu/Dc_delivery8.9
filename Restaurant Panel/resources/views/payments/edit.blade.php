@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Payment #{{ $payment['id'] }}</h3>
                </div>
                <form action="{{ route('payments.update', $payment['id']) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Amount</label>
                                    <input type="number" step="0.01" name="amount" class="form-control" 
                                           value="{{ $payment['data']['amount'] ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="pending" {{ ($payment['data']['status'] ?? '') == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="completed" {{ ($payment['data']['status'] ?? '') == 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="failed" {{ ($payment['data']['status'] ?? '') == 'failed' ? 'selected' : '' }}>Failed</option>
                                        <option value="refunded" {{ ($payment['data']['status'] ?? '') == 'refunded' ? 'selected' : '' }}>Refunded</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Transaction ID</label>
                            <input type="text" name="transaction_id" class="form-control" 
                                   value="{{ $payment['data']['transaction_id'] ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label>Payment Method</label>
                            <input type="text" name="payment_method" class="form-control" 
                                   value="{{ $payment['data']['payment_method'] ?? '' }}">
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="3">{{ $payment['data']['notes'] ?? '' }}</textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Update Payment</button>
                        <a href="{{ route('payments') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection