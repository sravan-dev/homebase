import 'package:flutter/material.dart';
import 'package:carousel_slider/carousel_slider.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter_svg/flutter_svg.dart';
import '../models/banner.dart';
import '../config/api_config.dart';

class BannerSlider extends StatefulWidget {
  final List<BannerModel> banners;
  const BannerSlider({super.key, required this.banners});

  @override
  State<BannerSlider> createState() => _BannerSliderState();
}

class _BannerSliderState extends State<BannerSlider> {
  int _current = 0;

  @override
  Widget build(BuildContext context) {
    const bannerH = 200.0;

    if (widget.banners.isEmpty) {
      return Container(
        height: bannerH,
        color: const Color(0xFFD32F2F),
        child: const Center(
          child: Text('Homebase Electrical Shop',
              style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.bold)),
        ),
      );
    }
    return Column(
      children: [
        CarouselSlider(
          options: CarouselOptions(
            height: bannerH,
            autoPlay: true,
            autoPlayInterval: const Duration(seconds: 4),
            viewportFraction: 1.0,
            padEnds: false,
            onPageChanged: (i, _) => setState(() => _current = i),
          ),
          items: widget.banners.map((b) {
            final url = '${ApiConfig.uploadsUrl}/banners/${b.image}';
            final isSvg = b.image.toLowerCase().endsWith('.svg');
            return SizedBox(
              width: double.infinity,
              height: bannerH,
              child: isSvg
                  ? SvgPicture.network(
                      url,
                      fit: BoxFit.cover,
                      width: double.infinity,
                      height: bannerH,
                      placeholderBuilder: (_) => Container(
                        width: double.infinity,
                        color: const Color(0xFFD32F2F),
                      ),
                    )
                  : CachedNetworkImage(
                      imageUrl: url,
                      fit: BoxFit.cover,
                      width: double.infinity,
                      placeholder: (_, __) =>
                          Container(color: const Color(0xFFD32F2F)),
                      errorWidget: (_, __, ___) => Container(
                        color: const Color(0xFFD32F2F),
                        child: const Icon(Icons.image, color: Colors.white, size: 48),
                      ),
                    ),
            );
          }).toList(),
        ),
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: widget.banners.asMap().entries.map((e) {
            return Container(
              width: _current == e.key ? 16 : 8,
              height: 8,
              margin: const EdgeInsets.symmetric(horizontal: 3, vertical: 6),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(4),
                color: _current == e.key
                    ? const Color(0xFFD32F2F)
                    : const Color(0xFFD32F2F).withOpacity(0.4),
              ),
            );
          }).toList(),
        ),
      ],
    );
  }
}
