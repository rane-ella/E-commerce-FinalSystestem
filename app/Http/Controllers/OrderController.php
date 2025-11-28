<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    // Show all orders for logged-in user
    public function index()
    {
        $orders = Order::with('items.product')->where('user_id', Auth::id())->get();
        return view('orders.index', compact('orders'));
    }

    // Show checkout page
    public function create()
    {
        $user = Auth::user();
        $cart = $user->cart;
        
        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Cart is empty.');
        }

        $cartItems = $cart->items()->with('product')->get();
        
        $subtotal = $cartItems->sum(function($item) {
            return $item->product->price * $item->quantity;
        });
        
        $shipping = 50.00;
        $discount = 0.00;
        $total = $subtotal + $shipping - $discount;

        return view('orders.create', compact('cartItems', 'subtotal', 'shipping', 'discount', 'total'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:cod,card,gcash',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        
        // Update user contact info if provided
        if ($request->has('address')) {
            $user->address = $request->address;
        }
        if ($request->has('phone')) {
            $user->phone = $request->phone;
        }
        $user->save();

        // Ensure user has phone and address
        if (!$user->phone || !$user->address) {
            return redirect()->route('checkout')->with('error', 'Please provide your shipping address and phone number.');
        }

        $cart = $user->cart;
        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $cartItems = $cart->items()->with('product')->get();
        $subtotal = $cartItems->sum(function($item) {
            return $item->product->price * $item->quantity;
        });
        
        $shipping = 50.00;
        $discount = 0.00;
        $total = $subtotal + $shipping - $discount;

        $order = Order::create([
            'user_id' => $user->id,
            'total_amount' => $total,
            'status' => 'pending',
            'payment_method' => $request->payment_method,
            'shipping_fee' => $shipping,
            'discount' => $discount,
            'notes' => $request->notes,
        ]);

        foreach ($cartItems as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'price' => $item->product->price,
            ]);

            // Deduct stock
            $item->product->decrement('stock', $item->quantity);
        }

        // Clear cart
        $cart->items()->delete();

        return redirect()->route('orders.receipt', $order)->with('success', 'Order placed successfully!');
    }

    // Show order receipt
    public function receipt(Order $order)
    {
        // Ensure the user owns the order
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }
        
        return view('orders.receipt', compact('order'));
    }

    public function cancel(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if (in_array($order->status, ['pending', 'processing'])) {
            // Restore stock
            foreach ($order->items as $item) {
                $item->product->increment('stock', $item->quantity);
            }

            $order->update(['status' => 'canceled']);
            return redirect()->back()->with('status', 'Order canceled successfully.');
        }

        return redirect()->back()->with('error', 'Order cannot be canceled.');
    }
}
