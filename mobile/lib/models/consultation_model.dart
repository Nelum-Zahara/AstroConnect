class ConsultationModel {
  final int id;
  final int astrologerId;
  final String astrologerName;
  final String? customerName;
  final String type;
  final String status;
  final double perMinuteRate;
  final int durationMinutes;
  final double totalAmount;
  final double? astrologerEarning;
  final int? rating;
  final String? review;
  final String? createdAt;

  ConsultationModel({
    required this.id,
    required this.astrologerId,
    required this.astrologerName,
    this.customerName,
    required this.type,
    required this.status,
    required this.perMinuteRate,
    required this.durationMinutes,
    required this.totalAmount,
    this.astrologerEarning,
    this.rating,
    this.review,
    this.createdAt,
  });

  factory ConsultationModel.fromJson(Map<String, dynamic> json) {
    final astro = json['astrologer'] as Map<String, dynamic>?;
    final user = json['user'] as Map<String, dynamic>?;
    return ConsultationModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      astrologerId: int.tryParse(json['astrologer_id']?.toString() ?? '0') ?? 0,
      astrologerName: astro?['name']?.toString() ?? 'Astrologer',
      customerName: user?['name']?.toString(),
      type: json['type']?.toString() ?? 'chat',
      status: json['status']?.toString() ?? 'pending',
      perMinuteRate:
          double.tryParse(json['per_minute_rate']?.toString() ?? '0') ?? 0.0,
      durationMinutes:
          int.tryParse(json['duration_minutes']?.toString() ?? '0') ?? 0,
      totalAmount:
          double.tryParse(json['total_amount']?.toString() ?? '0') ?? 0.0,
      astrologerEarning: json['astrologer_earning'] != null
          ? double.tryParse(json['astrologer_earning'].toString())
          : null,
      rating: json['rating'] != null
          ? int.tryParse(json['rating'].toString())
          : null,
      review: json['review']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class WalletTransactionModel {
  final int id;
  final String type;
  final double amount;
  final double balanceAfter;
  final String description;
  final String? referenceId;
  final String status;
  final String? createdAt;

  WalletTransactionModel({
    required this.id,
    required this.type,
    required this.amount,
    required this.balanceAfter,
    required this.description,
    this.referenceId,
    required this.status,
    this.createdAt,
  });

  factory WalletTransactionModel.fromJson(Map<String, dynamic> json) {
    return WalletTransactionModel(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      type: json['type']?.toString() ?? 'credit',
      amount: double.tryParse(json['amount']?.toString() ?? '0') ?? 0.0,
      balanceAfter:
          double.tryParse(json['balance_after']?.toString() ?? '0') ?? 0.0,
      description: json['description']?.toString() ?? '',
      referenceId: json['reference_id']?.toString(),
      status: json['status']?.toString() ?? 'completed',
      createdAt: json['created_at']?.toString(),
    );
  }
}

