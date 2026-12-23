@extends('layout')
@section('title', 'Receipt ' . $order->number)
@section('content')
  <style>
    main.receipt-page {
      max-width: 820px;
    }

    .receipt-page .panel {
      padding: clamp(14px, 4vw, 36px);
    }

    .receipt-page .actions {
      align-items: center;
      margin: 0 0 18px;
    }

    @media print {

      header,
      #toasts,
      .receipt-page .actions,
      .receipt-page .muted {
        display: none;
      }

      .receipt-page .panel {
        padding: 0;
        border: none;
      }

      .receipt-page .scroll {
        overflow: visible;
      }
    }
  </style>
  <main class="report receipt-page">
    <div class="actions">
      <a class="download" href="{{ URL::signedRoute('receipt.pdf', ['order' => $order]) }}">Download PDF</a>
      <button type="button" onclick="window.print()">Print receipt</button>
      <a class="forward" href="{{ route('billing') }}">Next customer</a>
    </div>
    <div class="panel">
      @include('receipt-document')
    </div>
    <p class="muted">The queue worker simulates sending the PDF to the customer. No email leaves the application.</p>
  </main>
  <script>
    if (location.hash === '#created') {
      toast('success', 'Order saved. Your receipt is ready.');
      history.replaceState(null, '', location.pathname + location.search);
    }
  </script>
@endsection