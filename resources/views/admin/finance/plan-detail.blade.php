@extends('layouts.app')
@section('page_title', 'Payment Plan — ' . $plan->student?->full_name)

@section('content')
@php $currency = current_school()?->currency() ?? 'GHS'; @endphp

<div style="max-width:780px;margin:0 auto;display:flex;flex-direction:column;gap:16px">

{{-- Back + Header --}}
<div style="display:flex;align-items:center;gap:10px">
    <a href="{{ route('admin.finance.plans') }}" style="color:#9ca3af;text-decoration:none;font-size:20px">←</a>
    <div style="flex:1">
        <h1 style="font-size:20px;font-weight:800;color:#111827">{{ $plan->student?->full_name }}</h1>
        <p style="font-size:11px;color:#9ca3af;margin-top:2px">
            {{ $plan->student?->index_number }} · {{ $plan->student?->class_?->name }} · {{ $plan->term?->name }}
        </p>
    </div>
    @php
        $statusColors = ['active'=>['#059669','#ecfdf5'],'completed'=>['#3b82f6','#eff6ff'],'cancelled'=>['#6b7280','#f3f4f6']];
        [$sc,$sb] = $statusColors[$plan->status] ?? ['#6b7280','#f3f4f6'];
    @endphp
    <span style="font-size:11px;font-weight:700;padding:4px 12px;border-radius:10px;background:{{ $sb }};color:{{ $sc }}">
        {{ ucfirst($plan->status) }}
    </span>
</div>

{{-- Summary cards --}}
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px">
    @foreach([
        ['Total',      $currency.' '.number_format($plan->total_amount,2),  '#111827'],
        ['Paid',       $currency.' '.number_format($plan->paid_amount,2),   '#059669'],
        ['Outstanding',$currency.' '.number_format($plan->outstandingAmount(),2), $plan->outstandingAmount() > 0 ? '#d97706' : '#059669'],
        ['Progress',   $plan->progressPercent().'%',                        '#3b82f6'],
    ] as $c)
    <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 16px">
        <p style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase">{{ $c[0] }}</p>
        <p style="font-size:20px;font-weight:800;color:{{ $c[2] }};margin-top:4px;font-variant-numeric:tabular-nums">{{ $c[1] }}</p>
    </div>
    @endforeach
</div>

{{-- Progress bar --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 16px">
    <div style="display:flex;justify-content:space-between;margin-bottom:6px">
        <span style="font-size:10px;font-weight:600;color:#6b7280">Payment Progress</span>
        <span style="font-size:10px;font-weight:700;color:#111827">{{ $plan->progressPercent() }}%</span>
    </div>
    <div style="height:8px;background:#f3f4f6;border-radius:4px;overflow:hidden">
        <div style="height:100%;width:{{ $plan->progressPercent() }}%;background:{{ $plan->progressPercent() >= 100 ? '#059669' : '#f59e0b' }};border-radius:4px;transition:width .4s"></div>
    </div>
</div>

{{-- Tranche timeline --}}
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:12px;overflow:hidden">
    <div style="padding:14px 18px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between">
        <p style="font-size:12px;font-weight:700;color:#111827">Instalment Schedule</p>
        <span style="font-size:10px;color:#9ca3af">{{ $plan->tranches->count() }} instalment(s)</span>
    </div>

    @foreach($plan->tranches as $tranche)
    @php $badge = $tranche->statusBadge(); @endphp
    <div style="padding:16px 18px;border-bottom:1px solid #f9fafb;display:flex;align-items:flex-start;gap:14px"
         x-data="{ paying: false, waiving: false }">

        {{-- Step indicator --}}
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;min-width:36px">
            <div style="width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;
                background:{{ $badge['bg'] }};color:{{ $badge['color'] }};border:2px solid {{ $tranche->isPaid() ? '#059669' : ($tranche->isOverdue() ? '#dc2626' : '#e5e7eb') }}">
                {{ $tranche->isPaid() ? '✓' : ($tranche->isWaived() ? '⊘' : $tranche->tranche_number) }}
            </div>
            @if(!$loop->last)
            <div style="width:2px;height:20px;background:#f3f4f6"></div>
            @endif
        </div>

        {{-- Content --}}
        <div style="flex:1;min-width:0">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <span style="font-size:13px;font-weight:700;color:#111827;font-variant-numeric:tabular-nums">
                    {{ $currency }} {{ number_format($tranche->amount, 2) }}
                </span>
                <span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:8px;background:{{ $badge['bg'] }};color:{{ $badge['color'] }}">
                    {{ $badge['label'] }}
                </span>
                @if($tranche->isDueSoon() && !$tranche->isPaid())
                <span style="font-size:9px;font-weight:700;padding:2px 6px;border-radius:8px;background:#fffbeb;color:#d97706">DUE SOON</span>
                @endif
            </div>
            <p style="font-size:11px;color:#6b7280;margin-top:2px">
                Due {{ $tranche->due_date->format('d M Y') }}
                @if($tranche->isPaid())
                · Paid {{ $tranche->paid_at?->format('d M Y') }}
                @if($tranche->payment)
                · <a href="{{ route('admin.finance.index') }}" style="color:var(--primary,#059669);text-decoration:none">{{ $tranche->payment->receipt_number }}</a>
                @endif
                @endif
                @if($tranche->notes)
                · <em style="color:#9ca3af">{{ $tranche->notes }}</em>
                @endif
            </p>

            {{-- Pay form --}}
            @if($plan->isActive() && !$tranche->isSettled())
            <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" @click="paying = !paying; waiving = false"
                    style="font-size:11px;padding:5px 12px;border-radius:6px;background:#059669;color:#fff;border:none;cursor:pointer;font-weight:600">
                    Record Payment
                </button>
                <button type="button" @click="waiving = !waiving; paying = false"
                    style="font-size:11px;padding:5px 12px;border-radius:6px;background:#f3f4f6;color:#374151;border:none;cursor:pointer">
                    Waive
                </button>
            </div>

            {{-- Pay form --}}
            <div x-show="paying" x-transition style="margin-top:10px;padding:14px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb">
                <form method="POST" action="{{ route('admin.finance.plan.pay-tranche', $tranche) }}">
                    @csrf
                    <p style="font-size:11px;font-weight:700;color:#374151;margin-bottom:10px">
                        Record payment for instalment {{ $tranche->tranche_number }} ({{ $currency }} {{ number_format($tranche->amount, 2) }})
                    </p>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px">
                        <div>
                            <label style="font-size:10px;font-weight:600;color:#6b7280">Category *</label>
                            <select name="finance_category_id" required style="width:100%;margin-top:3px;font-size:12px;padding:6px 8px;border:1px solid #e5e7eb;border-radius:6px">
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:10px;font-weight:600;color:#6b7280">Method *</label>
                            <select name="payment_method" required style="width:100%;margin-top:3px;font-size:12px;padding:6px 8px;border:1px solid #e5e7eb;border-radius:6px">
                                @foreach(\App\Models\FinancePayment::PAYMENT_METHODS as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="font-size:10px;font-weight:600;color:#6b7280">Date *</label>
                            <input type="date" name="payment_date" required value="{{ today()->toDateString() }}"
                                max="{{ today()->toDateString() }}"
                                style="width:100%;margin-top:3px;font-size:12px;padding:6px 8px;border:1px solid #e5e7eb;border-radius:6px">
                        </div>
                        <div>
                            <label style="font-size:10px;font-weight:600;color:#6b7280">Notes</label>
                            <input type="text" name="notes" maxlength="200"
                                style="width:100%;margin-top:3px;font-size:12px;padding:6px 8px;border:1px solid #e5e7eb;border-radius:6px">
                        </div>
                    </div>
                    <div style="display:flex;gap:8px">
                        <button type="submit" style="font-size:11px;padding:6px 16px;border-radius:6px;background:#059669;color:#fff;border:none;cursor:pointer;font-weight:600">
                            Confirm & Generate Receipt
                        </button>
                        <button type="button" @click="paying = false" style="font-size:11px;padding:6px 14px;border-radius:6px;background:#f3f4f6;color:#6b7280;border:none;cursor:pointer">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            {{-- Waive form --}}
            <div x-show="waiving" x-transition style="margin-top:10px;padding:14px;background:#fffbeb;border-radius:8px;border:1px solid #fde68a">
                <form method="POST" action="{{ route('admin.finance.plan.waive-tranche', $tranche) }}">
                    @csrf
                    <p style="font-size:11px;font-weight:700;color:#92400e;margin-bottom:8px">Waive instalment {{ $tranche->tranche_number }} ({{ $currency }} {{ number_format($tranche->amount, 2) }})?</p>
                    <input type="text" name="notes" maxlength="500" placeholder="Reason for waiver (optional)"
                        style="width:100%;font-size:12px;padding:6px 8px;border:1px solid #fde68a;border-radius:6px;margin-bottom:8px">
                    <div style="display:flex;gap:8px">
                        <button type="submit" style="font-size:11px;padding:6px 14px;border-radius:6px;background:#d97706;color:#fff;border:none;cursor:pointer;font-weight:600">Waive</button>
                        <button type="button" @click="waiving = false" style="font-size:11px;padding:6px 14px;border-radius:6px;background:#f3f4f6;color:#6b7280;border:none;cursor:pointer">Cancel</button>
                    </div>
                </form>
            </div>
            @endif
        </div>
    </div>
    @endforeach
</div>

{{-- Plan actions --}}
@if($plan->isActive())
<div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:10px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between"
     x-data="{ cancelling: false }">
    <p style="font-size:11px;color:#6b7280">Created {{ $plan->created_at->format('d M Y') }} by {{ $plan->createdBy?->name }}</p>
    <button type="button" @click="cancelling = !cancelling"
        style="font-size:11px;padding:5px 12px;border-radius:6px;background:#fef2f2;color:#dc2626;border:1px solid #fecaca;cursor:pointer">
        Cancel Plan
    </button>
    <div x-show="cancelling" x-transition
         style="position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:50;display:flex;align-items:center;justify-content:center">
        <div style="background:#fff;border-radius:12px;padding:24px;max-width:400px;width:90%">
            <p style="font-size:14px;font-weight:700;color:#111827;margin-bottom:12px">Cancel Payment Plan</p>
            <form method="POST" action="{{ route('admin.finance.plan.cancel', $plan) }}">
                @csrf
                <textarea name="reason" required rows="3" placeholder="Reason for cancellation…"
                    style="width:100%;font-size:12px;padding:8px 10px;border:1px solid #e5e7eb;border-radius:6px;margin-bottom:12px"></textarea>
                <div style="display:flex;gap:8px;justify-content:flex-end">
                    <button type="button" @click="cancelling = false"
                        style="font-size:12px;padding:7px 16px;border-radius:6px;background:#f3f4f6;color:#374151;border:none;cursor:pointer">
                        Back
                    </button>
                    <button type="submit"
                        style="font-size:12px;padding:7px 16px;border-radius:6px;background:#dc2626;color:#fff;border:none;cursor:pointer;font-weight:600">
                        Yes, Cancel Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($plan->notes)
<div style="background:#f9fafb;border-radius:8px;padding:12px 16px">
    <p style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase;margin-bottom:4px">Notes</p>
    <p style="font-size:12px;color:#374151">{{ $plan->notes }}</p>
</div>
@endif

</div>
@endsection
