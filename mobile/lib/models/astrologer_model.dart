class AstrologerModel {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String gender;
  final List<String> specialties;
  final List<String> languages;
  final int experienceYears;
  final double perMinuteChatRate;
  final double perMinuteCallRate;
  final String? bio;
  final double rating;
  final int totalReviews;
  final int totalConsultations;
  final bool isVerified;
  final String status;

  AstrologerModel({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    required this.gender,
    required this.specialties,
    required this.languages,
    required this.experienceYears,
    required this.perMinuteChatRate,
    required this.perMinuteCallRate,
    this.bio,
    required this.rating,
    required this.totalReviews,
    required this.totalConsultations,
    required this.isVerified,
    required this.status,
  });

  factory AstrologerModel.fromJson(Map<String, dynamic> json) {
    return AstrologerModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      name: json['name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phone: json['phone']?.toString(),
      gender: json['gender']?.toString() ?? 'male',
      specialties: (json['specialties'] as List<dynamic>?)
              ?.map((e) => e.toString())
              .toList() ??
          [],
      languages: (json['languages'] as List<dynamic>?)
              ?.map((e) => e.toString())
              .toList() ??
          [],
      experienceYears:
          int.tryParse(json['experience_years']?.toString() ?? '0') ?? 0,
      perMinuteChatRate:
          double.tryParse(json['per_minute_chat_rate']?.toString() ?? '0') ?? 0.0,
      perMinuteCallRate:
          double.tryParse(json['per_minute_call_rate']?.toString() ?? '0') ?? 0.0,
      bio: json['bio']?.toString(),
      rating: double.tryParse(json['rating']?.toString() ?? '5.0') ?? 5.0,
      totalReviews:
          int.tryParse(json['total_reviews']?.toString() ?? '0') ?? 0,
      totalConsultations:
          int.tryParse(json['total_consultations']?.toString() ?? '0') ?? 0,
      isVerified: json['is_verified'] == true || json['is_verified'] == 1,
      status: json['status']?.toString() ?? 'offline',
    );
  }

  bool get isOnline => status == 'online';
  bool get isBusy => status == 'busy';
}

