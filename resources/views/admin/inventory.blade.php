@extends('layouts.app')
@section('content')
<h1>Inventory Monitoring</h1>

<div class="grid-2">
    <div class="card">
        <h2>Add New Item</h2>
        <form method="POST" action="{{ route('admin.inventory.store') }}">
            @csrf
            <label>Item Name</label>
            <input type="text" name="item_name" required>

            <label>Category</label>
            <input type="text" name="category" placeholder="Medicine / Vaccine / Supply">

            <label>Quantity</label>
            <input type="number" name="quantity" min="0" required>

            <label>Unit</label>
            <input type="text" name="unit" placeholder="pcs, bottles, vials">

            <label>Reorder Level</label>
            <input type="number" name="reorder_level" min="0" value="10">

            <button class="btn" style="margin-top:16px;">Add Item</button>
        </form>
    </div>

    <div class="card">
        <h2>Stock Levels</h2>
        <table>
            <tr><th>Item</th><th>Category</th><th>Qty</th><th>Reorder At</th><th></th></tr>
            @foreach($items as $it)
            <tr style="{{ $it->isLowStock() ? 'background:#FBEAE5;' : '' }}">
                <td>{{ $it->item_name }}</td>
                <td>{{ $it->category }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.inventory.qty', $it) }}" style="display:flex; gap:6px;">
                        @csrf
                        <input type="number" name="quantity" value="{{ $it->quantity }}" style="width:70px;">
                        <button class="btn" style="padding:4px 10px;">Save</button>
                    </form>
                </td>
                <td>{{ $it->reorder_level }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.inventory.destroy', $it) }}" onsubmit="return confirm('Delete this item?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger" style="padding:4px 10px;">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </table>
    </div>
</div>
@endsection
