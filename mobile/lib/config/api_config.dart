import 'package:flutter/foundation.dart';

/// API base URL configuration for AstroConnect Flutter app.
/// Automatically connects to the local Laravel backend.
class ApiConfig {
  /// Your computer's local Wi-Fi IP address.
  /// Allows physical mobile phones on the same Wi-Fi and emulators to reach the server.
  static const String localIp = '192.168.0.102';
  static const int port = 8080;

  static String get baseUrl {
    if (kIsWeb) {
      return 'http://127.0.0.1:$port/api/v1';
    }
    // For physical phones on the same Wi-Fi network and emulators:
    return 'http://$localIp:$port/api/v1';
  }
}

