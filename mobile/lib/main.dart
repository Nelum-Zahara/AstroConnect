import 'package:flutter/material.dart';
import 'models/user_model.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'services/api_service.dart';

void main() {
  runApp(const AstroConnectApp());
}

class AstroConnectApp extends StatelessWidget {
  const AstroConnectApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'AstroConnect',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF6C3EF4),
          primary: const Color(0xFF6C3EF4),
          secondary: const Color(0xFFF5A623),
        ),
        scaffoldBackgroundColor: const Color(0xFFF5F3FF),
      ),
      home: const _AuthGate(),
    );
  }
}

class _AuthGate extends StatefulWidget {
  const _AuthGate();

  @override
  State<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<_AuthGate> {
  final _api = ApiService();
  late final Future<UserModel?> _sessionFuture;

  @override
  void initState() {
    super.initState();
    _sessionFuture = _restoreSession();
  }

  Future<UserModel?> _restoreSession() async {
    final token = await _api.getToken();
    if (token == null || token.isEmpty) {
      return null;
    }
    try {
      return await _api.getMe();
    } catch (_) {
      await _api.clearToken();
      return null;
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<UserModel?>(
      future: _sessionFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Scaffold(
            backgroundColor: Color(0xFF1E1B4B),
            body: Center(
              child: CircularProgressIndicator(color: Color(0xFFF5A623)),
            ),
          );
        }

        final user = snapshot.data;
        if (user != null) {
          return HomeScreen(initialUser: user);
        }
        return const LoginScreen();
      },
    );
  }
}
