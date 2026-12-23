@extends('layout')
@section('title', 'Order History')
@section('content')
  <main class="report">
    <h1>Order History</h1>
    <form class="filters" action="{{ route('history') }}">
      <label>Customer email
        <input type="email" name="email" required value="{{ $email }}" placeholder="thomas@example.com">
      </label>
      <button>Find orders</button>
      @if($email)<a href="{{ route('history') }}">Clear search</a>@endif
    </form>
    @if($customer)
      <script>toast('success', 'Order history loaded. Total orders: ' + @js($orders->total()));</script>
      <h2>{{ $customer->name }} · {{ $orders->total() }} {{ Str::plural('order', $orders->total()) }}</h2>
      @forelse($orders as $order)
        <article class="panel">
          <p class="print-only">{{ $customer->name }} · {{ $customer->email }}</p>
          <h2>{{ $order->number }} · @include('receipt-time')</h2>
          @foreach($order->items as $item)
            <p>{{ $item->quantity }} × {{ $item->product->name }} · ₹{{ App\Support\Money::format($item->line_total_paise) }}
            </p>
          @endforeach
          <div class="muted">Subtotal ₹{{ App\Support\Money::format($order->subtotal_paise) }} · Tax
            ₹{{ App\Support\Money::format($order->tax_paise) }}</div>
          <strong>Total ₹{{ App\Support\Money::format($order->grand_total_paise) }}</strong>
          @if($order->amount_tendered_paise !== null)
            <p>Paid ₹{{ App\Support\Money::format($order->amount_tendered_paise) }} · Change
              ₹{{ App\Support\Money::format($order->change_due_paise) }}</p>
          @endif
          <div class="actions">
            <a href="{{ URL::signedRoute('receipt', ['order' => $order]) }}">View receipt</a>
            <a class="download" href="{{ URL::signedRoute('receipt.pdf', ['order' => $order]) }}">Download PDF</a>
            <button type="button" class="print-order">Print receipt</button>
          </div>
        </article>
      @empty
        <p>No orders found for this customer.</p>
      @endforelse
      <div class="pager">
        @if($orders->previousPageUrl()) <a rel="prev" href="{{ $orders->previousPageUrl() }}">Newer orders</a> @endif
        @if($orders->nextPageUrl()) <a rel="next" href="{{ $orders->nextPageUrl() }}">Older orders</a> @endif
      </div>
    @elseif($email)
      <script>toast('info', 'No customer found for this email.');</script>
      <p>No customer found for this email.</p>
    @endif
  </main>
  <script>
    document.querySelectorAll('.print-order').forEach(button => {
      button.onclick = () => {
        const receipt = button.closest('article');
        receipt.classList.add('printing');
        window.print();
      };
    });
    window.addEventListener('afterprint', () => document.querySelector('.printing')?.classList.remove('printing'));
  </script>
@endsection