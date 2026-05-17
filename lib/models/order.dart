class Order {
  final int id;
  final double totalAmount;
  final String status;
  final String createdAt;
  final List<dynamic> items;

  Order({
    required this.id,
    required this.totalAmount,
    required this.status,
    required this.createdAt,
    required this.items,
  });

  factory Order.fromJson(Map<String, dynamic> json) => Order(
        id: json['id'],
        totalAmount: double.tryParse(json['total_amount'].toString()) ?? 0.0,
        status: json['status'] ?? 'pending',
        createdAt: json['created_at'] ?? '',
        items: json['items'] ?? [],
      );
}
