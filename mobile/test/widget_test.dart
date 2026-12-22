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
    expect(find.text('Join as Astrologer (Verify ID Card)'), findsOneWidget);
  });

  testWidgets('Pressing Enter on LoginScreen password submits form',
      (WidgetTester tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: LoginScreen()),
    );

    await tester.enterText(
      find.widgetWithText(TextFormField, 'Email Address'),
      'invalid-email',
    );
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Password'),
      '123',
    );
    await tester.testTextInput.receiveAction(TextInputAction.done);
    await tester.pump();

    expect(find.text('Enter a valid email'), findsOneWidget);
    expect(find.text('Minimum 6 characters'), findsOneWidget);
  });
}
