import 'package:flutter/material.dart';
import '../models/user.dart';
import '../services/auth_service.dart';
import '../services/api_service.dart';

class AuthProvider extends ChangeNotifier {
  User? _user;
  bool _isGuest = false;
  bool _initialized = false;

  final _authService = AuthService();
  final _api = ApiService();

  User? get user => _user;
  bool get isLoggedIn => _user != null;
  bool get isGuest => _isGuest;
  bool get initialized => _initialized;
  bool get hasAccess => _isLoggedIn || _isGuest;
  bool get _isLoggedIn => _user != null;

  Future<void> init() async {
    _user = await _authService.getUser();
    _isGuest = await _authService.isGuest();
    _initialized = true;
    notifyListeners();
  }

  Future<Map<String, dynamic>> login(String email, String password) async {
    final res = await _api.login(email, password);
    if (res['success']) {
      _user = User.fromJson(res['data']);
      _isGuest = false;
      await _authService.saveUser(_user!);
      await _authService.clearGuest();
      notifyListeners();
    }
    return res;
  }

  Future<Map<String, dynamic>> register(
      String name, String email, String phone, String password) async {
    final res = await _api.register(name, email, phone, password);
    if (res['success']) {
      _user = User.fromJson(res['data']);
      _isGuest = false;
      await _authService.saveUser(_user!);
      await _authService.clearGuest();
      notifyListeners();
    }
    return res;
  }

  void continueAsGuest() {
    _isGuest = true;
    _authService.saveGuest();
    notifyListeners();
  }

  Future<void> logout() async {
    await _authService.logout();
    await _authService.clearGuest();
    _user = null;
    _isGuest = false;
    notifyListeners();
  }
}
