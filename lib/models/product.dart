class Product {
  final int id;
  final int categoryId;
  final int? subcategoryId;
  final String name;
  final String description;
  final double price;
  final int stock;
  final String? image;
  final String? categoryName;

  Product({
    required this.id,
    required this.categoryId,
    this.subcategoryId,
    required this.name,
    required this.description,
    required this.price,
    required this.stock,
    this.image,
    this.categoryName,
  });

  factory Product.fromJson(Map<String, dynamic> json) => Product(
        id: json['id'],
        categoryId: json['category_id'],
        subcategoryId: json['subcategory_id'],
        name: json['name'],
        description: json['description'] ?? '',
        price: double.tryParse(json['price'].toString()) ?? 0.0,
        stock: json['stock'] ?? 0,
        image: json['image'],
        categoryName: json['category_name'],
      );
}
