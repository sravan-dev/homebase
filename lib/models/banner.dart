class BannerModel {
  final int id;
  final String image;
  final String? link;

  BannerModel({required this.id, required this.image, this.link});

  factory BannerModel.fromJson(Map<String, dynamic> json) => BannerModel(
        id: json['id'],
        image: json['image'],
        link: json['link'],
      );
}
