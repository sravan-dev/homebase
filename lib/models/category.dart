class Category {
  final int id;
  final String name;
  final String? image;

  Category({required this.id, required this.name, this.image});

  factory Category.fromJson(Map<String, dynamic> json) => Category(
        id: json['id'],
        name: json['name'],
        image: json['image'],
      );
}

class Subcategory {
  final int id;
  final int categoryId;
  final String name;
  final String? image;

  Subcategory({
    required this.id,
    required this.categoryId,
    required this.name,
    this.image,
  });

  factory Subcategory.fromJson(Map<String, dynamic> json) => Subcategory(
        id: json['id'],
        categoryId: json['category_id'],
        name: json['name'],
        image: json['image'],
      );
}
