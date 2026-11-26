import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:astroconnect_mobile/screens/login_screen.dart';

void main() {
  testWidgets('LoginScreen renders AstroConnect sign-in UI',
      (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: LoginScreen()),
    );

    expect(find.text('Sign In'), findsOneWidget);
    expect(find.text('Email Address'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
  });
}
