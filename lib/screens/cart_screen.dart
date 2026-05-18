import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/theme.dart';
import '../providers/cart_provider.dart';
import '../providers/auth_provider.dart';
import '../providers/settings_provider.dart';
import '../services/api_service.dart';
import 'login_screen.dart';

class CartScreen extends StatelessWidget {
  const CartScreen({super.key});

  Future<void> _orderViaWhatsApp(BuildContext context, CartProvider cart) async {
    final settings = context.read<SettingsProvider>();
    final message  = cart.toWhatsAppMessage(settings.appName);
    final encoded  = Uri.encodeComponent(message);
    final phone    = settings.whatsappNumber;

    if (phone.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('WhatsApp number not configured in admin settings'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    // Try native WhatsApp scheme first (no browser redirect)
    final nativeUri = Uri.parse('whatsapp://send?phone=$phone&text=$encoded');
    final webUri    = Uri.parse('https://wa.me/$phone?text=$encoded');

    try {
      if (await canLaunchUrl(nativeUri)) {
        await launchUrl(nativeUri, mode: LaunchMode.externalApplication);
      } else {
        await launchUrl(webUri, mode: LaunchMode.externalApplication);
      }
    } catch (_) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('WhatsApp not installed. Opening web instead…'),
            backgroundColor: Colors.orange,
          ),
        );
        await launchUrl(webUri, mode: LaunchMode.externalApplication);
      }
    }
  }

  Future<void> _requireLoginThen(BuildContext context, AuthProvider auth,
      Future<void> Function() action) async {
    if (!auth.isLoggedIn) {
      // Prompt guest to login
      await showDialog(
        context: context,
        builder: (_) => AlertDialog(
          title: const Text('Login Required'),
          content: const Text(
              'Please login or create an account to place an order.'),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () {
                Navigator.pop(context);
                Navigator.push(context,
                    MaterialPageRoute(builder: (_) => const LoginScreen()));
              },
              child: const Text('Login / Register'),
            ),
          ],
        ),
      );
      return;
    }
    await action();
  }

  Future<void> _placeOrder(BuildContext context, CartProvider cart, AuthProvider auth) async {
    await _requireLoginThen(context, auth, () async {
      final res = await ApiService().createOrder(
        auth.user!.id,
        cart.toOrderItems(),
        cart.total,
      );
      if (res['success']) {
        cart.clear();
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
              content: Text('Order placed! We will contact you via WhatsApp.'),
              backgroundColor: Colors.green),
        );
        Navigator.pop(context);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final cart = context.watch<CartProvider>();
    final auth = context.watch<AuthProvider>();

    return Scaffold(
      backgroundColor: AppTheme.bgGrey,
      appBar: AppBar(
        title: const Text('My Cart'),
        actions: [
          if (cart.items.isNotEmpty)
            TextButton(
              onPressed: () => showDialog(
                context: context,
                builder: (_) => AlertDialog(
                  title: const Text('Clear Cart'),
                  content: const Text('Remove all items from cart?'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
                    ElevatedButton(
                      onPressed: () {
                        cart.clear();
                        Navigator.pop(context);
                      },
                      child: const Text('Clear'),
                    ),
                  ],
                ),
              ),
              child: const Text('Clear', style: TextStyle(color: Colors.white)),
            ),
        ],
      ),
      body: cart.items.isEmpty
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.shopping_cart_outlined, size: 80, color: AppTheme.textGrey),
                  const SizedBox(height: 16),
                  const Text('Your cart is empty', style: TextStyle(color: AppTheme.textGrey, fontSize: 16)),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: () => Navigator.pop(context),
                    child: const Text('Continue Shopping'),
                  ),
                ],
              ),
            )
          : Column(
              children: [
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.all(12),
                    itemCount: cart.items.length,
                    itemBuilder: (_, i) {
                      final item = cart.items[i];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(item.product.name,
                                        style: const TextStyle(fontWeight: FontWeight.bold)),
                                    Text('₹${item.product.price.toStringAsFixed(2)}',
                                        style: const TextStyle(color: AppTheme.primaryRed)),
                                  ],
                                ),
                              ),
                              Row(
                                children: [
                                  IconButton(
                                    icon: const Icon(Icons.remove_circle_outline,
                                        color: AppTheme.primaryRed),
                                    onPressed: () => cart.updateQuantity(
                                        item.product.id, item.quantity - 1),
                                  ),
                                  Text('${item.quantity}',
                                      style: const TextStyle(
                                          fontWeight: FontWeight.bold, fontSize: 16)),
                                  IconButton(
                                    icon: const Icon(Icons.add_circle_outline,
                                        color: AppTheme.primaryRed),
                                    onPressed: () => cart.updateQuantity(
                                        item.product.id, item.quantity + 1),
                                  ),
                                ],
                              ),
                              Column(
                                children: [
                                  Text('₹${item.subtotal.toStringAsFixed(2)}',
                                      style: const TextStyle(fontWeight: FontWeight.bold)),
                                  IconButton(
                                    icon: const Icon(Icons.delete_outline, color: Colors.grey),
                                    onPressed: () => cart.removeItem(item.product.id),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),

                // Order summary
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    boxShadow: [BoxShadow(color: Colors.black.withOpacity(0.05), blurRadius: 10)],
                  ),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Total:', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                          Text('₹${cart.total.toStringAsFixed(2)}',
                              style: const TextStyle(
                                  fontSize: 20, color: AppTheme.primaryRed, fontWeight: FontWeight.bold)),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton.icon(
                              icon: const Icon(Icons.chat, color: Color(0xFF25D366)),
                              label: const Text('Order via WhatsApp',
                                  style: TextStyle(color: Color(0xFF25D366))),
                              style: OutlinedButton.styleFrom(
                                side: const BorderSide(color: Color(0xFF25D366)),
                                padding: const EdgeInsets.symmetric(vertical: 12),
                              ),
                              onPressed: () => _orderViaWhatsApp(context, cart),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          icon: const Icon(Icons.check_circle_outline),
                          label: const Text('Place Order', style: TextStyle(fontSize: 16)),
                          onPressed: () => _placeOrder(context, cart, auth),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
    );
  }
}
