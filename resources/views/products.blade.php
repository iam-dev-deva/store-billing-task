@extends('layout')
@section('title', $threshold === null ? 'Products' : 'Low Stock')
@section('content')
  <main class="report">
    <h1>@yield('title')</h1>
    @if($threshold !== null)
      @if(request()->has('threshold') && !$errors->any())
        <script>toast('success', 'Filter applied. Showing products below ' + @js($threshold) + ' units.');</script>
      @endif
      <form class="filters" action="{{ route('low-stock') }}">
        <label>Show products with fewer units than
          <input type="number" name="threshold" min="1" required value="{{ $threshold }}">
        </label>
        <button>Apply</button>
        <a href="{{ route('low-stock') }}">Reset</a>
      </form>
    @endif
    @if($products->isNotEmpty())
      <label for="search">Search by product name or code</label>
      <input type="search" id="search" placeholder="Type a name or code">
      <p id="matches" role="status" class="muted">{{ $products->count() }} products</p>
    @endif
    <div class="scroll">
      <table>
        <thead>
          <tr>
            <th>Product</th>
            <th>Code</th>
            <th class="num">Unit price</th>
            <th class="num">Tax</th>
            <th class="num">In stock</th>
          </tr>
        </thead>
        <tbody>
          @forelse($products as $product)
            <tr data-product>
              <td>{{ $product->name }}</td>
              <td>{{ $product->code }}</td>
              <td class="num">₹{{ App\Support\Money::format($product->price_paise) }}</td>
              <td class="num">{{ $product->tax_percent }}%</td>
              <td class="num">
                <strong @if(!$product->stock_on_hand) class="error" @endif>
                  {{ $product->stock_on_hand ?: 'Out of stock' }}
                </strong>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5">{{ $threshold === null ? 'No products yet.' : 'No products below this threshold.' }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </main>
  <script>
    const rows = document.querySelectorAll('[data-product]');
    document.getElementById('search')?.addEventListener('input', event => {
      const query = event.target.value.toLowerCase().trim();
      let count = 0;
      for (const row of rows) {
        const text = row.cells[0].textContent + ' ' + row.cells[1].textContent;
        row.hidden = !text.toLowerCase().includes(query);
        if (!row.hidden) count++;
      }
      document.getElementById('matches').textContent = count
        ? count + ' of ' + rows.length + ' products' : 'No matches. Try another name or code.';
    });
  </script>
@endsection
