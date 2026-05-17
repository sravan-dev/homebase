import 'dart:convert';
import 'package:http/http.dart' as http;
import '../config/api_config.dart';
import '../models/banner.dart';
import '../models/category.dart';
import '../models/product.dart';
import '../models/order.dart';

class ApiService {
  static final ApiService _instance = ApiService._internal();
  factory ApiService() => _instance;
  ApiService._internal();

  Future<Map<String, dynamic>> login(String email, String password) async {
    final res = await http.post(
      Uri.parse('${ApiConfig.apiUrl}?action=login'),
      body: {'email': email, 'password': password},
    );
    return jsonDecode(res.body);
  }

  Future<Map<String, dynamic>> register(
      String name, String email, String phone, String password) async {
    final res = await http.post(
      Uri.parse('${ApiConfig.apiUrl}?action=register'),
      body: {
        'name': name,
        'email': email,
        'phone': phone,
        'password': password,
      },
    );
    return jsonDecode(res.body);
  }

  Future<List<BannerModel>> getBanners() async {
    final res = await http.get(Uri.parse('${ApiConfig.apiUrl}?action=banners'));
    final data = jsonDecode(res.body);
    if (data['success']) {
      return (data['data'] as List).map((e) => BannerModel.fromJson(e)).toList();
    }
    return [];
  }

  Future<List<Category>> getCategories() async {
    final res = await http.get(Uri.parse('${ApiConfig.apiUrl}?action=categories'));
    final data = jsonDecode(res.body);
    if (data['success']) {
      return (data['data'] as List).map((e) => Category.fromJson(e)).toList();
    }
    return [];
  }

  Future<List<Subcategory>> getSubcategories(int categoryId) async {
    final res = await http.get(
      Uri.parse('${ApiConfig.apiUrl}?action=subcategories&category_id=$categoryId'),
    );
    final data = jsonDecode(res.body);
    if (data['success']) {
      return (data['data'] as List).map((e) => Subcategory.fromJson(e)).toList();
    }
    return [];
  }

  Future<List<Product>> getProducts({int? categoryId, int? subcategoryId, String? search, bool featured = false}) async {
    String url = '${ApiConfig.apiUrl}?action=products';
    if (categoryId != null) url += '&category_id=$categoryId';
    if (subcategoryId != null) url += '&subcategory_id=$subcategoryId';
    if (search != null && search.isNotEmpty) url += '&search=$search';
    if (featured) url += '&featured=1';
    final res = await http.get(Uri.parse(url));
    final data = jsonDecode(res.body);
    if (data['success']) {
      return (data['data'] as List).map((e) => Product.fromJson(e)).toList();
    }
    return [];
  }

  Future<Product?> getProduct(int id) async {
    final res = await http.get(Uri.parse('${ApiConfig.apiUrl}?action=product&id=$id'));
    final data = jsonDecode(res.body);
    if (data['success']) return Product.fromJson(data['data']);
    return null;
  }

  Future<Map<String, dynamic>> createOrder(
      int userId, List<Map<String, dynamic>> items, double total) async {
    final res = await http.post(
      Uri.parse('${ApiConfig.apiUrl}?action=create_order'),
      body: {
        'user_id': userId.toString(),
        'items': jsonEncode(items),
        'total_amount': total.toString(),
      },
    );
    return jsonDecode(res.body);
  }

  Future<List<Order>> getOrders(int userId) async {
    final res = await http.get(
      Uri.parse('${ApiConfig.apiUrl}?action=orders&user_id=$userId'),
    );
    final data = jsonDecode(res.body);
    if (data['success']) {
      return (data['data'] as List).map((e) => Order.fromJson(e)).toList();
    }
    return [];
  }

  Future<Map<String, dynamic>> getSettings() async {
    final res = await http.get(Uri.parse('${ApiConfig.apiUrl}?action=settings'));
    return jsonDecode(res.body);
  }
}
