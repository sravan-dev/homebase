import 'package:flutter/material.dart';
import '../models/cart_item.dart';
import '../models/product.dart';

class CartProvider extends ChangeNotifier {
  final List<CartItem> _items = [];

  List<CartItem> get items => _items;

  int get itemCount => _items.fold(0, (sum, i) => sum + i.quantity);

  double get total => _items.fold(0, (sum, i) => sum + i.subtotal);

  void addItem(Product product) {
    final idx = _items.indexWhere((i) => i.product.id == product.id);
    if (idx >= 0) {
      _items[idx].quantity++;
    } else {
      _items.add(CartItem(product: product));
    }
    notifyListeners();
  }

  void removeItem(int productId) {
    _items.removeWhere((i) => i.product.id == productId);
    notifyListeners();
  }

  void updateQuantity(int productId, int qty) {
    final idx = _items.indexWhere((i) => i.product.id == productId);
    if (idx >= 0) {
      if (qty <= 0) {
        _items.removeAt(idx);
      } else {
        _items[idx].quantity = qty;
      }
      notifyListeners();
    }
  }

  void clear() {
    _items.clear();
    notifyListeners();
  }

  List<Map<String, dynamic>> toOrderItems() => _items
      .map((i) => {
            'product_id': i.product.id,
            'name': i.product.name,
            'price': i.product.price,
            'quantity': i.quantity,
            'subtotal': i.subtotal,
          })
      .toList();

  String toWhatsAppMessage(String shopName) {
    final buffer = StringBuffer();
    buffer.writeln('*$shopName - New Order*');
    buffer.writeln('─────────────────');
    for (final item in _items) {
      buffer.writeln('• ${item.product.name}');
      buffer.writeln('  Qty: ${item.quantity} x ₹${item.product.price.toStringAsFixed(2)}');
      buffer.writeln('  Subtotal: ₹${item.subtotal.toStringAsFixed(2)}');
    }
    buffer.writeln('─────────────────');
    buffer.writeln('*Total: ₹${total.toStringAsFixed(2)}*');
    return buffer.toString();
  }
}
