class UserModel {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String role;
  final String gender;
  final String? dateOfBirth;
  final String? timeOfBirth;
  final String? placeOfBirth;
  final double walletBalance;

  UserModel({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    required this.role,
    required this.gender,
    this.dateOfBirth,
    this.timeOfBirth,
    this.placeOfBirth,
    required this.walletBalance,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      name: json['name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phone: json['phone']?.toString(),
      role: json['role']?.toString() ?? 'user',
      gender: json['gender']?.toString() ?? 'male',
      dateOfBirth: json['date_of_birth']?.toString(),
      timeOfBirth: json['time_of_birth']?.toString(),
      placeOfBirth: json['place_of_birth']?.toString(),
      walletBalance: double.tryParse(json['wallet_balance']?.toString() ?? '0') ?? 0.0,
    );
  }
}

