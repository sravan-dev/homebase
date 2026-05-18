import 'package:flutter/material.dart';
import '../services/api_service.dart';

class SettingsProvider extends ChangeNotifier {
  Map<String, String> _settings = {};
  bool _initialized = false;

  bool get initialized => _initialized;

  String get whatsappNumber =>
      _settings['whatsapp']?.replaceAll(RegExp(r'[^0-9]'), '') ?? '';
  String get appName => _settings['app_name'] ?? 'Homebase';
  String get currency => _settings['currency'] ?? '₹';

  Future<void> init() async {
    try {
      final res = await ApiService().getSettings();
      if (res['success'] == true && res['data'] is Map) {
        _settings = Map<String, String>.from(
          (res['data'] as Map).map((k, v) => MapEntry(k.toString(), v.toString())),
        );
      }
    } catch (_) {}
    _initialized = true;
    notifyListeners();
  }
}
