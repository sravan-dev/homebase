import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter_svg/flutter_svg.dart';
import '../models/category.dart';
import '../config/api_config.dart';
import '../config/theme.dart';

class CategoryCard extends StatelessWidget {
  final Category category;
  final VoidCallback? onTap;

  const CategoryCard({super.key, required this.category, this.onTap});

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          Container(
            width: 70,
            height: 70,
            decoration: BoxDecoration(
              color: AppTheme.primaryRed.withOpacity(0.1),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppTheme.primaryRed.withOpacity(0.3)),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: category.image != null
                  ? (category.image!.toLowerCase().endsWith('.svg')
                      ? SvgPicture.network(
                          '${ApiConfig.uploadsUrl}/categories/${category.image}',
                          fit: BoxFit.cover,
                          placeholderBuilder: (_) => const Icon(Icons.category, color: AppTheme.primaryRed, size: 32),
                        )
                      : CachedNetworkImage(
                          imageUrl: '${ApiConfig.uploadsUrl}/categories/${category.image}',
                          fit: BoxFit.cover,
                          placeholder: (_, __) => const Icon(Icons.category, color: AppTheme.primaryRed, size: 32),
                          errorWidget: (_, __, ___) =>
                              const Icon(Icons.category, color: AppTheme.primaryRed, size: 32),
                        ))
                  : const Icon(Icons.category, color: AppTheme.primaryRed, size: 32),
            ),
          ),
          const SizedBox(height: 6),
          SizedBox(
            width: 75,
            child: Text(
              category.name,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w500),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}
