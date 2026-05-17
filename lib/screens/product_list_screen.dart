import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../config/theme.dart';
import '../services/api_service.dart';
import '../models/category.dart';
import '../models/product.dart';
import '../providers/cart_provider.dart';
import '../widgets/product_card.dart';
import 'product_detail_screen.dart';
import 'cart_screen.dart';
import 'package:badges/badges.dart' as badges;

class ProductListScreen extends StatefulWidget {
  final Category? category;
  final String? search;

  const ProductListScreen({super.key, this.category, this.search});

  @override
  State<ProductListScreen> createState() => _ProductListScreenState();
}

class _ProductListScreenState extends State<ProductListScreen> {
  final _api = ApiService();
  List<Product> _products = [];
  List<Subcategory> _subcategories = [];
  int? _selectedSubcat;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    if (widget.category != null) {
      final subs = await _api.getSubcategories(widget.category!.id);
      setState(() => _subcategories = subs);
    }
    final products = await _api.getProducts(
      categoryId: widget.category?.id,
      subcategoryId: _selectedSubcat,
      search: widget.search,
    );
    if (mounted) {
      setState(() {
        _products = products;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final cart = context.watch<CartProvider>();

    return Scaffold(
      backgroundColor: AppTheme.bgGrey,
      appBar: AppBar(
        title: Text(widget.search != null
            ? 'Search: ${widget.search}'
            : widget.category?.name ?? 'All Products'),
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
      body: Column(
        children: [
          if (_subcategories.isNotEmpty)
            SizedBox(
              height: 48,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                children: [
                  Padding(
                    padding: const EdgeInsets.only(right: 8),
                    child: FilterChip(
                      label: const Text('All'),
                      selected: _selectedSubcat == null,
                      selectedColor: AppTheme.primaryRed.withOpacity(0.2),
                      onSelected: (_) {
                        setState(() => _selectedSubcat = null);
                        _load();
                      },
                    ),
                  ),
                  ..._subcategories.map((s) => Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: FilterChip(
                          label: Text(s.name),
                          selected: _selectedSubcat == s.id,
                          selectedColor: AppTheme.primaryRed.withOpacity(0.2),
                          onSelected: (_) {
                            setState(() => _selectedSubcat = s.id);
                            _load();
                          },
                        ),
                      )),
                ],
              ),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator(color: AppTheme.primaryRed))
                : _products.isEmpty
                    ? const Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.search_off, size: 64, color: AppTheme.textGrey),
                            SizedBox(height: 12),
                            Text('No products found', style: TextStyle(color: AppTheme.textGrey)),
                          ],
                        ),
                      )
                    : GridView.builder(
                        padding: const EdgeInsets.all(8),
                        gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                          crossAxisCount: 2,
                          childAspectRatio: 0.72,
                          crossAxisSpacing: 8,
                          mainAxisSpacing: 8,
                        ),
                        itemCount: _products.length,
                        itemBuilder: (_, i) => ProductCard(
                          product: _products[i],
                          onTap: () => Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => ProductDetailScreen(product: _products[i]),
                            ),
                          ),
                        ),
                      ),
          ),
        ],
      ),
    );
  }
}
