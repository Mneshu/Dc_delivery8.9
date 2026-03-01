@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Edit Earning #{{ $earning->id }}</h3>
                </div>
                <form action="{{ route('earnings.update', $earning->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Amount</label>
                                    <input type="number" step="0.01" name="amount" 
                                           class="form-control" value="{{ $earning->amount }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="pending" {{ $earning->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="processing" {{ $earning->status == 'processing' ? 'selected' : '' }}>Processing</option>
                                        <option value="completed" {{ $earning->status == 'completed' ? 'selected' : '' }}>Completed</option>
                                        <option value="cancelled" {{ $earning->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Commission Rate (%)</label>
                                    <input type="number" step="0.01" name="commission_rate" 
                                           class="form-control" value="{{ $earning->commission_rate }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Commission Amount</label>
                                    <input type="number" step="0.01" name="commission_amount" 
                                           class="form-control" value="{{ $earning->commission_amount }}">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" class="form-control" rows="3">{{ $earning->notes }}</textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Update Earning</button>
                        <a href="{{ route('earnings') }}" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection