import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:provider/provider.dart';
import '../config/theme.dart';
import '../config/api_config.dart';
import '../models/product.dart';
import '../providers/cart_provider.dart';
import 'cart_screen.dart';
import 'package:badges/badges.dart' as badges;

class ProductDetailScreen extends StatefulWidget {
  final Product product;
  const ProductDetailScreen({super.key, required this.product});

  @override
  State<ProductDetailScreen> createState() => _ProductDetailScreenState();
}

class _ProductDetailScreenState extends State<ProductDetailScreen> {
  int _qty = 1;

  @override
  Widget build(BuildContext context) {
    final cart = context.watch<CartProvider>();
    final p = widget.product;

    return Scaffold(
      backgroundColor: AppTheme.bgGrey,
      appBar: AppBar(
        title: Text(p.name),
        actions: [
          IconButton(
            icon: badges.Badge(
              showBadge: cart.itemCount > 0,
              badgeContent: Text('${cart.itemCount}',
                  style: const TextStyle(color: Colors.white, fontSize: 10)),
              child: const Icon(Icons.shopping_cart),
            ),
            onPressed: () => Navigator.push(
                context, MaterialPageRoute(builder: (_) => const CartScreen())),
          ),
        ],
      ),
      body: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Product image
            Container(
              height: 280,
              color: Colors.white,
              width: double.infinity,
              child: p.image != null
                  ? (p.image!.toLowerCase().endsWith('.svg')
                      ? SvgPicture.network(
                          '${ApiConfig.uploadsUrl}/products/${p.image}',
                          fit: BoxFit.contain,
                          width: double.infinity,
                          placeholderBuilder: (_) => const Center(
                              child: CircularProgressIndicator(color: AppTheme.primaryRed)),
                        )
                      : CachedNetworkImage(
                          imageUrl: '${ApiConfig.uploadsUrl}/products/${p.image}',
                          fit: BoxFit.contain,
                          placeholder: (_, __) => const Center(
                              child: CircularProgressIndicator(color: AppTheme.primaryRed)),
                          errorWidget: (_, __, ___) =>
                              const Icon(Icons.electrical_services, size: 80, color: AppTheme.primaryRed),
                        ))
                  : const Icon(Icons.electrical_services, size: 80, color: AppTheme.primaryRed),
            ),

            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(p.name,
                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  Text('₹${p.price.toStringAsFixed(2)}',
                      style: const TextStyle(
                          fontSize: 24, color: AppTheme.primaryRed, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: p.stock > 0
                          ? Colors.green.withOpacity(0.1)
                          : Colors.red.withOpacity(0.1),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      p.stock > 0 ? 'In Stock (${p.stock})' : 'Out of Stock',
                      style: TextStyle(
                          color: p.stock > 0 ? Colors.green : Colors.red,
                          fontWeight: FontWeight.w500),
                    ),
                  ),
                  const SizedBox(height: 16),
                  if (p.description.isNotEmpty) ...[
                    const Text('Description',
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 8),
                    Text(p.description, style: const TextStyle(color: AppTheme.textGrey, height: 1.5)),
                    const SizedBox(height: 16),
                  ],

                  // Quantity selector
                  Row(
                    children: [
                      const Text('Quantity:', style: TextStyle(fontWeight: FontWeight.bold)),
                      const SizedBox(width: 16),
                      Container(
                        decoration: BoxDecoration(
                          border: Border.all(color: AppTheme.primaryRed),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Row(
                          children: [
                            IconButton(
                              icon: const Icon(Icons.remove, size: 18),
                              onPressed: _qty > 1 ? () => setState(() => _qty--) : null,
                              color: AppTheme.primaryRed,
                            ),
                            Text('$_qty',
                                style: const TextStyle(
                                    fontSize: 16, fontWeight: FontWeight.bold)),
                            IconButton(
                              icon: const Icon(Icons.add, size: 18),
                              onPressed: () => setState(() => _qty++),
                              color: AppTheme.primaryRed,
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),

                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      icon: const Icon(Icons.add_shopping_cart),
                      label: const Text('Add to Cart', style: TextStyle(fontSize: 16)),
                      onPressed: p.stock > 0
                          ? () {
                              for (int i = 0; i < _qty; i++) {
                                context.read<CartProvider>().addItem(p);
                              }
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text('$_qty x ${p.name} added to cart'),
                                  backgroundColor: AppTheme.primaryRed,
                                ),
                              );
                            }
                          : null,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
