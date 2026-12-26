import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../config/api_config.dart';
import '../models/astrologer_model.dart';
import '../models/consultation_model.dart';
import '../models/user_model.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;

  ApiException(this.message, {this.statusCode});

  @override
  String toString() => message;
}

class ApiService {
  static const _tokenKey = 'astroconnect_auth_token';

  Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  Future<void> saveToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
  }

  Future<void> clearToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }

  Future<Map<String, String>> _headers({bool auth = false}) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (auth) {
      final token = await getToken();
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }
    return headers;
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    final body = response.body.isNotEmpty
        ? jsonDecode(response.body) as Map<String, dynamic>
        : <String, dynamic>{};

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return body;
    }

    // Extract Laravel validation or error message
    String message = body['message']?.toString() ?? 'Request failed (${response.statusCode})';
    if (body['errors'] is Map<String, dynamic>) {
      final errors = body['errors'] as Map<String, dynamic>;
      if (errors.isNotEmpty) {
        final firstError = errors.values.first;
        if (firstError is List && firstError.isNotEmpty) {
          message = firstError.first.toString();
        }
      }
    }
    throw ApiException(message, statusCode: response.statusCode);
  }

  // ---------------------------------------------------------------------------
  // Auth
  // ---------------------------------------------------------------------------

  Future<UserModel> login(String email, String password) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/auth/login'),
      headers: await _headers(),
      body: jsonEncode({'email': email, 'password': password}),
    );

    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    await saveToken(data['token'].toString());
    return UserModel.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<UserModel> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? phone,
  }) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/auth/register'),
      headers: await _headers(),
      body: jsonEncode({
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
        if (phone != null && phone.isNotEmpty) 'phone': phone,
      }),
    );

    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    await saveToken(data['token'].toString());
    return UserModel.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<UserModel> getMe() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/auth/me'),
      headers: await _headers(auth: true),
    );

    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    return UserModel.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<void> logout() async {
    try {
      await http.post(
        Uri.parse('${ApiConfig.baseUrl}/auth/logout'),
        headers: await _headers(auth: true),
      );
    } finally {
      await clearToken();
    }
  }

  // ---------------------------------------------------------------------------
  // Banners & Astrologers
  // ---------------------------------------------------------------------------

  Future<Map<String, dynamic>> getBanners() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/banners'),
      headers: await _headers(),
    );
    final json = _decodeResponse(response);
    return json['data'] as Map<String, dynamic>;
  }

  Future<List<String>> getSpecialties() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/astrologers/specialties'),
      headers: await _headers(),
    );
    final json = _decodeResponse(response);
    return (json['data'] as List<dynamic>).map((e) => e.toString()).toList();
  }

  Future<List<String>> getLanguages() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/astrologers/languages'),
      headers: await _headers(),
    );
    final json = _decodeResponse(response);
    return (json['data'] as List<dynamic>).map((e) => e.toString()).toList();
  }

  Future<List<AstrologerModel>> getAstrologers({
    String? search,
    String? status,
    String? specialty,
    String? language,
  }) async {
    final queryParams = <String, String>{};
    if (search != null && search.trim().isNotEmpty) {
      queryParams['search'] = search.trim();
    }
    if (status != null && status.isNotEmpty) {
      queryParams['status'] = status;
    }
    if (specialty != null && specialty.isNotEmpty) {
      queryParams['specialty'] = specialty;
    }
    if (language != null && language.isNotEmpty) {
      queryParams['language'] = language;
    }

    final uri = Uri.parse('${ApiConfig.baseUrl}/astrologers')
        .replace(queryParameters: queryParams.isEmpty ? null : queryParams);

    final response = await http.get(uri, headers: await _headers());
    final json = _decodeResponse(response);
    final list = json['data'] as List<dynamic>;
    return list
        .map((item) => AstrologerModel.fromJson(item as Map<String, dynamic>))
        .toList();
  }

  // ---------------------------------------------------------------------------
  // Wallet & Transactions
  // ---------------------------------------------------------------------------

  Future<Map<String, dynamic>> getWallet() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/wallet'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    return json['data'] as Map<String, dynamic>;
  }

  Future<double> rechargeWallet(double amount, {String paymentMethod = 'upi'}) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/wallet/recharge'),
      headers: await _headers(auth: true),
      body: jsonEncode({
        'amount': amount,
        'payment_method': paymentMethod,
      }),
    );
    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    return double.tryParse(data['new_balance'].toString()) ?? 0.0;
  }

  Future<List<WalletTransactionModel>> getTransactions() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/wallet/transactions'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    final list = json['data'] as List<dynamic>;
    return list
        .map((e) => WalletTransactionModel.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  // ---------------------------------------------------------------------------
  // Consultations
  // ---------------------------------------------------------------------------

  Future<List<ConsultationModel>> getConsultations() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/consultations'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    final list = json['data'] as List<dynamic>;
    return list
        .map((e) => ConsultationModel.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  Future<ConsultationModel> initiateConsultation(int astrologerId, String type) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/consultations/initiate'),
      headers: await _headers(auth: true),
      body: jsonEncode({
        'astrologer_id': astrologerId,
        'type': type,
      }),
    );
    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    return ConsultationModel.fromJson(data['consultation'] as Map<String, dynamic>);
  }

  Future<Map<String, dynamic>> endConsultation(int consultationId) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/consultations/$consultationId/end'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    return json['data'] as Map<String, dynamic>;
  }

  Future<void> rateConsultation(
    int consultationId, {
    required int rating,
    String? review,
  }) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/consultations/$consultationId/rate'),
      headers: await _headers(auth: true),
      body: jsonEncode({
        'rating': rating,
        if (review != null && review.trim().isNotEmpty) 'review': review.trim(),
      }),
    );
    _decodeResponse(response);
  }

  Future<List<Map<String, dynamic>>> getConsultationMessages(
    int consultationId,
  ) async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/consultations/$consultationId/messages'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    return (json['data'] as List<dynamic>)
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  Future<Map<String, dynamic>> sendConsultationMessage(
    int consultationId,
    String message,
  ) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/consultations/$consultationId/messages'),
      headers: await _headers(auth: true),
      body: jsonEncode({'message': message}),
    );
    final json = _decodeResponse(response);
    return json['data'] as Map<String, dynamic>;
  }

  Future<List<Map<String, dynamic>>> getHoroscopes() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/horoscopes'),
      headers: await _headers(),
    );
    final json = _decodeResponse(response);
    return (json['data'] as List<dynamic>)
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  Future<List<Map<String, dynamic>>> getAstrologerReviews(
    int astrologerId,
  ) async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/astrologers/$astrologerId/reviews'),
      headers: await _headers(),
    );
    final json = _decodeResponse(response);
    return (json['data'] as List<dynamic>)
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  Future<UserModel> updateProfile({
    String? name,
    String? phone,
    String? gender,
    String? dateOfBirth,
    String? timeOfBirth,
    String? placeOfBirth,
  }) async {
    final response = await http.put(
      Uri.parse('${ApiConfig.baseUrl}/auth/profile'),
      headers: await _headers(auth: true),
      body: jsonEncode({
        'name': ?name,
        'phone': ?phone,
        'gender': ?gender,
        'date_of_birth': ?dateOfBirth,
        'time_of_birth': ?timeOfBirth,
        'place_of_birth': ?placeOfBirth,
      }),
    );
    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    return UserModel.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<void> changePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await http.post(
      Uri.parse('${ApiConfig.baseUrl}/auth/change-password'),
      headers: await _headers(auth: true),
      body: jsonEncode({
        'current_password': currentPassword,
        'password': password,
        'password_confirmation': passwordConfirmation,
      }),
    );
    _decodeResponse(response);
  }

  // ---------------------------------------------------------------------------
  // Astrologer Provider Panel
  // ---------------------------------------------------------------------------

  Future<Map<String, dynamic>> getAstrologerPanelProfile() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/astrologer/profile'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    return json['data'] as Map<String, dynamic>;
  }

  Future<AstrologerModel> updateAstrologerStatus(String status) async {
    final response = await http.patch(
      Uri.parse('${ApiConfig.baseUrl}/astrologer/status'),
      headers: await _headers(auth: true),
      body: jsonEncode({'status': status}),
    );
    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    return AstrologerModel.fromJson(data['astrologer'] as Map<String, dynamic>);
  }

  Future<List<ConsultationModel>> getAstrologerConsultations() async {
    final response = await http.get(
      Uri.parse('${ApiConfig.baseUrl}/astrologer/consultations'),
      headers: await _headers(auth: true),
    );
    final json = _decodeResponse(response);
    final list = json['data'] as List<dynamic>;
    return list
        .map((e) => ConsultationModel.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  /// Self-register a new astrologer and immediately verify via ID card scan.
  Future<Map<String, dynamic>> registerAstrologerWithIdCard({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? phone,
    int experienceYears = 1,
    double chatRate = 20.0,
    double callRate = 25.0,
    List<String> specialties = const ['Vedic Astrology'],
    List<String> languages = const ['English', 'Hindi'],
    String? bio,
    required String idCardType,
    required String idCardNumber,
    required List<int> idCardImageBytes,
    String filename = 'id_card.jpg',
  }) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/astrologers/register'),
    );
    request.headers['Accept'] = 'application/json';
    request.fields.addAll({
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      if (phone != null && phone.isNotEmpty) 'phone': phone,
      'experience_years': experienceYears.toString(),
      'per_minute_chat_rate': chatRate.toString(),
      'per_minute_call_rate': callRate.toString(),
      if (bio != null && bio.isNotEmpty) 'bio': bio,
      'id_card_type': idCardType,
      'id_card_number': idCardNumber,
    });

    for (var i = 0; i < specialties.length; i++) {
      request.fields['specialties[$i]'] = specialties[i];
    }
    for (var i = 0; i < languages.length; i++) {
      request.fields['languages[$i]'] = languages[i];
    }

    request.files.add(
      http.MultipartFile.fromBytes(
        'id_card_image',
        idCardImageBytes,
        filename: filename,
      ),
    );

    final streamed = await request.send();
    final response = await http.Response.fromStream(streamed);
    final json = _decodeResponse(response);
    final data = json['data'] as Map<String, dynamic>;
    if (data['token'] != null) {
      await saveToken(data['token'].toString());
    }
    return {
      'user': UserModel.fromJson(data['user'] as Map<String, dynamic>),
      'astrologer': data['astrologer'] as Map<String, dynamic>,
      'message': json['message']?.toString() ?? 'Verified!',
    };
  }

  /// Verify an existing logged-in astrologer by uploading/scanning an ID card.
  Future<Map<String, dynamic>> verifyAstrologerIdentity({
    required String idCardType,
    required String idCardNumber,
    required List<int> idCardImageBytes,
    String filename = 'id_card.jpg',
  }) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/astrologers/verify-identity'),
    );
    request.headers['Accept'] = 'application/json';
    final token = await getToken();
    if (token != null && token.isNotEmpty) {
      request.headers['Authorization'] = 'Bearer $token';
    }
    request.fields.addAll({
      'id_card_type': idCardType,
      'id_card_number': idCardNumber,
    });
    request.files.add(
      http.MultipartFile.fromBytes(
        'id_card_image',
        idCardImageBytes,
        filename: filename,
      ),
    );

    final streamed = await request.send();
    final response = await http.Response.fromStream(streamed);
    final json = _decodeResponse(response);
    return json['data'] as Map<String, dynamic>;
  }
}

