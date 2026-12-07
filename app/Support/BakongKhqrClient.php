<?php

namespace App\Support;

use App\Exceptions\PaymentException;
use Illuminate\Support\Facades\Http;
use KHQR\BakongKHQR;
use KHQR\Helpers\KHQRData;
use KHQR\Models\IndividualInfo;

class BakongKhqrClient
{
    /**
     * Generate a Bakong KHQR payload (qr string + md5 hash) for a USD payment.
     *
     * @return array{qr: string, md5: string}
     */
    public function generate(float $amount, string $billNumber, string $purpose = 'Research paper subscription.'): array
    {
        if (! class_exists(BakongKHQR::class) || ! class_exists(IndividualInfo::class)) {
            throw new PaymentException('Bakong KHQR SDK is not installed.');
        }

        $individualInfo = new IndividualInfo(
            bakongAccountID: (string) config('services.bakong.account_id'),
            merchantName: (string) config('services.bakong.merchant_name'),
            merchantCity: (string) config('services.bakong.merchant_city', 'Phnom Penh'),
            storeLabel: (string) config('services.bakong.store_label', 'CAMNOI Journal'),
            mobileNumber: (string) config('services.bakong.mobile_number'),
            billNumber: $billNumber,
            purposeOfTransaction: $purpose,
            currency: KHQRData::CURRENCY_USD,
            amount: $amount,
            expirationTimestamp: (string) ((int) floor(microtime(true) * 1000) + 5 * 60 * 1000),
        );

        $response = BakongKHQR::generateIndividual($individualInfo);

        if (($response->status['code'] ?? null) === 0 && is_array($response->data)) {
            return [
                'qr' => (string) ($response->data['qr'] ?? ''),
                'md5' => (string) ($response->data['md5'] ?? ''),
            ];
        }

        throw new PaymentException('Failed to generate QR code.');
    }

    /**
     * Verify transaction settlement with NBC Bakong Open API by MD5 hash.
     */
    public function checkTransactionByMd5(string $md5): bool
    {
        $response = Http::timeout(5)
            ->withToken((string) config('services.bakong.token'))
            ->post((string) config('services.bakong.check_url', 'https://api-bakong.nbc.gov.kh/v1/check_transaction_by_md5'), [
                'md5' => $md5,
            ]);

        return $response->successful() && $response->json('responseCode') === 0;
    }
}
