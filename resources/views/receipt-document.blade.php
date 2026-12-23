@php($money = static fn($paise) => '₹' . \App\Support\Money::format($paise))
<style>
  .slip {
    font-family: "DejaVu Sans", sans-serif;
    font-size: 10pt;
    color: #1e2a3a;
    overflow-wrap: anywhere;
    word-wrap: break-word;
  }

  .slip h1 {
    font-size: 18pt;
    margin: 6px 0;
  }

  .slip .brand {
    color: #216346;
    font-weight: bold;
    letter-spacing: 2px;
  }

  .slip table {
    border-collapse: collapse;
    width: 100%;
    border: 0;
    margin-top: 18px;
  }

  .slip th,
  .slip td {
    font-size: 9pt;
    padding: 8px 5px;
    text-align: right;
    border-bottom: 1px solid #dce2e8;
  }

  .slip th {
    background: #edf2f6;
  }

  .slip tr {
    page-break-inside: avoid;
  }

  .slip td:first-child,
  .slip th:first-child {
    text-align: left;
  }

  .slip .summary {
    width: 100%;
    page-break-inside: avoid;
  }

  .slip .total td {
    color: #165438;
    font-weight: bold;
    font-size: 12pt;
    background: #edf8f2;
  }

  @media screen {
    .slip .items {
      min-width: 480px;
    }
  }
</style>
<div class="slip">
  <div class="brand">STORE BILLING</div>
  <h1>Receipt {{ $order->number }}</h1>
  <div>@include('receipt-time')</div>
  <p><strong>{{ $order->customer->name }}</strong><br>{{ $order->customer->email }}</p>
  <div class="scroll">
    <table class="items">
      <thead>
        <tr>
          <th>Product</th>
          <th>Qty</th>
          <th>Unit price</th>
          <th>Tax</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        @foreach($order->items as $item)
          <tr>
            <td>{{ $item->product->name }}</td>
            <td>{{ $item->quantity }}</td>
            <td>{{ $money($item->unit_price_paise) }}</td>
            <td>{{ $money($item->line_tax_paise) }}</td>
            <td>{{ $money($item->line_total_paise) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <table class="summary">
    <tr>
      <td>Subtotal</td>
      <td>{{ $money($order->subtotal_paise) }}</td>
    </tr>
    <tr>
      <td>Tax</td>
      <td>{{ $money($order->tax_paise) }}</td>
    </tr>
    <tr class="total">
      <td>Grand total</td>
      <td>{{ $money($order->grand_total_paise) }}</td>
    </tr>
    @if($order->amount_tendered_paise !== null)
      <tr>
        <td>Amount paid</td>
        <td>{{ $money($order->amount_tendered_paise) }}</td>
      </tr>
      <tr>
        <td>Balance to return</td>
        <td><strong>{{ $money($order->change_due_paise) }}</strong></td>
      </tr>
    @else
      <tr>
        <td>Payment balance</td>
        <td>Payment not recorded</td>
      </tr>
    @endif
  </table>
</div>